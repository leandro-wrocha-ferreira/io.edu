<?php

namespace tests\unit\usecases\queue;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\queue\FailedJob;
use app\domain\queue\value_objects\QueueName;
use app\usecases\queue\RetryFailedJobUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockQueue;
use tests\unit\mocks\repositories\MockFailedJobRepository;
use tests\unit\mocks\repositories\MockTransactionManager;

/**
 * Unit tests for RetryFailedJobUseCase.
 */
class RetryFailedJobUseCaseTest extends TestCase
{
	private MockFailedJobRepository $failed_job_repository;
	private MockQueue $queue;
	private MockTransactionManager $transaction;
	private RetryFailedJobUseCase $use_case;

	protected function setUp(): void
	{
		parent::setUp();
		$this->failed_job_repository = new MockFailedJobRepository();
		$this->queue = new MockQueue();
		$this->transaction = new MockTransactionManager();
		$this->use_case = new RetryFailedJobUseCase(
			$this->failed_job_repository,
			$this->queue,
			$this->transaction
		);
	}

	/**
	 * Test retrying a single failed job re-enqueues it and removes the dead-letter record.
	 *
	 * @return void
	 */
	public function test_retry_single_failed_job_requeues_and_deletes_record(): void
	{
		$failed_id = $this->failed_job_repository->save(FailedJob::create(
			QueueName::high(),
			'App\\Jobs\\SendEmail',
			['user_id' => 10],
			3,
			'SMTP down',
			55
		));

		$count = $this->use_case->execute($failed_id);

		$this->assertSame(1, $count);
		$this->assertTrue($this->transaction->was_committed());
		$this->assertNull($this->failed_job_repository->find_by_id($failed_id));
		$this->queue->assert_dispatched('App\\Jobs\\SendEmail', 'high');

		$dispatched = $this->queue->get_dispatched();
		$this->assertSame(['user_id' => 10], $dispatched[0]['payload']);
	}

	/**
	 * Test retrying all failed jobs re-enqueues every record atomically.
	 *
	 * @return void
	 */
	public function test_retry_all_failed_jobs_requeues_entire_batch(): void
	{
		$this->failed_job_repository->save(FailedJob::create(QueueName::default(), 'JobOne', ['item' => 1], 3, 'Err 1'));
		$this->failed_job_repository->save(FailedJob::create(QueueName::low(), 'JobTwo', ['item' => 2], 3, 'Err 2'));

		$count = $this->use_case->execute('all');

		$this->assertSame(2, $count);
		$this->assertCount(0, $this->failed_job_repository->find_all());
		$this->queue->assert_dispatched('JobOne', 'default');
		$this->queue->assert_dispatched('JobTwo', 'low');
	}

	/**
	 * Test retrying all when dead-letter table is empty returns zero.
	 *
	 * @return void
	 */
	public function test_retry_all_when_empty_returns_zero(): void
	{
		$count = $this->use_case->execute('all');

		$this->assertSame(0, $count);
		$this->assertCount(0, $this->queue->get_dispatched());
	}

	/**
	 * Test retrying a non-existent failed job ID throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_retry_non_existent_id_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Failed job not found');

		$this->use_case->execute(99999);
	}

	/**
	 * Test invalid target argument throws ValidationException.
	 *
	 * @return void
	 */
	public function test_retry_invalid_target_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid failed job target');

		$this->use_case->execute('invalid-target');
	}
}
