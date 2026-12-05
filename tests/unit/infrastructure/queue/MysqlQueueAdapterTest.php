<?php

namespace tests\unit\infrastructure\queue;

use app\domain\exceptions\ValidationException;
use app\domain\queue\value_objects\QueueName;
use app\infrastructure\queue\MysqlQueueAdapter;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockJobRepository;

/**
 * Unit tests for MysqlQueueAdapter.
 */
class MysqlQueueAdapterTest extends TestCase
{
	private MockJobRepository $job_repository;
	private MysqlQueueAdapter $adapter;

	protected function setUp(): void
	{
		parent::setUp();
		$this->job_repository = new MockJobRepository();
		$this->adapter = new MysqlQueueAdapter($this->job_repository);
	}

	/**
	 * Test immediate dispatch defaults to 'default' queue and stores payload.
	 *
	 * @return void
	 */
	public function test_dispatch_enqueues_job_with_default_queue(): void
	{
		$job_id = $this->adapter->dispatch('App\\Jobs\\TestJob', ['order_id' => 123]);

		$this->assertGreaterThan(0, $job_id);
		$jobs = $this->job_repository->get_all();
		$this->assertCount(1, $jobs);
		$this->assertSame('default', (string) $jobs[0]->get_queue());
		$this->assertSame('App\\Jobs\\TestJob', $jobs[0]->get_job_class());
		$this->assertSame(123, $jobs[0]->get_payload()->get('order_id'));
		$this->assertSame(3, $jobs[0]->get_max_attempts());
	}

	/**
	 * Test delayed dispatch sets future available_at timestamp on target priority queue.
	 *
	 * @return void
	 */
	public function test_dispatch_delayed_schedules_future_available_at(): void
	{
		$before_timestamp = time();
		$job_id = $this->adapter->dispatch_delayed(
			'App\\Jobs\\ReminderJob',
			['user_id' => 55],
			120,
			QueueName::high(),
			5
		);

		$this->assertGreaterThan(0, $job_id);
		$jobs = $this->job_repository->get_all();
		$this->assertCount(1, $jobs);
		$this->assertSame('high', (string) $jobs[0]->get_queue());
		$this->assertSame(5, $jobs[0]->get_max_attempts());
		$this->assertGreaterThanOrEqual($before_timestamp + 118, $jobs[0]->get_available_at()->getTimestamp());
	}

	/**
	 * Test negative delay seconds throws ValidationException.
	 *
	 * @return void
	 */
	public function test_dispatch_delayed_rejects_negative_delay(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Delay seconds must be zero or positive');

		$this->adapter->dispatch_delayed('App\\Jobs\\TestJob', [], -5);
	}
}
