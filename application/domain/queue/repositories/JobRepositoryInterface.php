<?php

namespace app\domain\queue\repositories;

use app\domain\queue\Job;
use app\domain\queue\value_objects\QueueName;
use DateTime;

/**
 * Repository interface for active queued jobs persistence and atomic claiming.
 */
interface JobRepositoryInterface
{
	/**
	 * Enqueue a new job into persistence.
	 *
	 * @param Job $job Job entity to persist
	 * @return int Persisted job ID
	 */
	public function enqueue(Job $job): int;

	/**
	 * Atomically claim the next eligible job respecting queue priority order.
	 *
	 * @param array<int, QueueName|string> $queues Queues ordered by priority
	 * @param int $reserve_timeout_seconds Stale lock recovery threshold in seconds
	 * @return Job|null Claimed job or null if no jobs are available
	 */
	public function claim_next(array $queues, int $reserve_timeout_seconds): ?Job;

	/**
	 * Permanently delete a job from the active queue by ID.
	 *
	 * @param int $job_id Job ID
	 * @return void
	 */
	public function delete_by_id(int $job_id): void;

	/**
	 * Release a reserved job back into the queue for a future retry.
	 *
	 * @param int $job_id Job ID
	 * @param DateTime $available_at Timestamp when the job becomes eligible again
	 * @param string $error_message Error description from the failed attempt
	 * @return void
	 */
	public function release_for_retry(int $job_id, DateTime $available_at, string $error_message): void;
}
