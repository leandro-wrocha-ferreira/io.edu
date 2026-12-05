<?php

namespace tests\unit\usecases\queue;

use app\domain\queue\FailedJob;
use app\domain\queue\value_objects\QueueName;
use app\usecases\queue\ListFailedJobsUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockFailedJobRepository;

/**
 * Unit tests for ListFailedJobsUseCase.
 */
class ListFailedJobsUseCaseTest extends TestCase
{
	private MockFailedJobRepository $failed_job_repository;
	private ListFailedJobsUseCase $use_case;

	protected function setUp(): void
	{
		parent::setUp();
		$this->failed_job_repository = new MockFailedJobRepository();
		$this->use_case = new ListFailedJobsUseCase($this->failed_job_repository);
	}

	/**
	 * Test execute returns empty array when no failed jobs exist.
	 *
	 * @return void
	 */
	public function test_returns_empty_array_when_none_exist(): void
	{
		$result = $this->use_case->execute();

		$this->assertSame([], $result);
	}

	/**
	 * Test execute returns failed jobs ordered by failed_at descending respecting limit.
	 *
	 * @return void
	 */
	public function test_returns_failed_jobs_ordered_by_failed_at_desc(): void
	{
		$this->failed_job_repository->save(FailedJob::create(
			QueueName::default(),
			'OlderJob',
			['id' => 1],
			3,
			'Error 1',
			10,
			new DateTime('2026-11-30 10:00:00')
		));
		$this->failed_job_repository->save(FailedJob::create(
			QueueName::high(),
			'NewestJob',
			['id' => 2],
			3,
			'Error 2',
			11,
			new DateTime('2026-11-30 12:00:00')
		));
		$this->failed_job_repository->save(FailedJob::create(
			QueueName::low(),
			'MiddleJob',
			['id' => 3],
			3,
			'Error 3',
			12,
			new DateTime('2026-11-30 11:00:00')
		));

		$result = $this->use_case->execute(2);

		$this->assertCount(2, $result);
		$this->assertSame('NewestJob', $result[0]->get_job_class());
		$this->assertSame('MiddleJob', $result[1]->get_job_class());
	}
}
