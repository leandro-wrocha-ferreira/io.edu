<?php

namespace tests\unit\mocks\repositories;

use app\domain\queue\Job;
use app\domain\queue\repositories\JobRepositoryInterface;
use app\models\dtos\JobDto;
use app\models\mappers\JobMapper;
use DateTime;

/**
 * Shared in-memory mock repository for Job queue tests.
 */
class MockJobRepository implements JobRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function enqueue(Job $job): int
	{
		$id = $this->auto_increment++;
		$data = JobMapper::to_database_create($job);
		$data['id'] = $id;
		$data['created_at'] = $job->get_created_at()->format('Y-m-d H:i:s');
		$this->rows[$id] = $data;

		return $id;
	}

	/**
	 * {@inheritDoc}
	 */
	public function claim_next(array $queues, int $reserve_timeout_seconds = 300): ?Job
	{
		if (empty($queues)) {
			return null;
		}

		$now_datetime = new DateTime();
		$now = $now_datetime->format('Y-m-d H:i:s');
		$stale_threshold = (clone $now_datetime)
			->modify('-' . max(1, $reserve_timeout_seconds) . ' seconds')
			->format('Y-m-d H:i:s');

		foreach ($queues as $queue) {
			$queue_name = (string) $queue;
			foreach ($this->rows as $job_id => $row) {
				if ($row['queue'] !== $queue_name) {
					continue;
				}
				if ($row['available_at'] > $now) {
					continue;
				}
				if ($row['reserved_at'] !== null && $row['reserved_at'] >= $stale_threshold) {
					continue;
				}

				$this->rows[$job_id]['reserved_at'] = $now;
				$this->rows[$job_id]['attempts'] = (int) $row['attempts'] + 1;

				return JobMapper::to_entity(new JobDto($this->rows[$job_id]));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_by_id(int $job_id): void
	{
		unset($this->rows[$job_id]);
	}

	/**
	 * {@inheritDoc}
	 */
	public function release_for_retry(int $job_id, DateTime $available_at, string $error_message): void
	{
		if (!isset($this->rows[$job_id])) {
			return;
		}

		$this->rows[$job_id]['reserved_at'] = null;
		$this->rows[$job_id]['available_at'] = $available_at->format('Y-m-d H:i:s');
		$this->rows[$job_id]['last_error'] = $error_message;
	}

	/**
	 * Return all stored jobs in memory for test assertions.
	 *
	 * @return array<int, Job>
	 */
	public function get_all(): array
	{
		$jobs = [];
		foreach ($this->rows as $row) {
			$job = JobMapper::to_entity(new JobDto($row));
			if ($job !== null) {
				$jobs[] = $job;
			}
		}

		return $jobs;
	}
}
