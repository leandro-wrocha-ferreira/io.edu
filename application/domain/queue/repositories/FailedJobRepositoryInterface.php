<?php

namespace app\domain\queue\repositories;

use app\domain\queue\FailedJob;

/**
 * Repository interface for dead-letter failed_jobs persistence.
 */
interface FailedJobRepositoryInterface
{
	/**
	 * Save a failed job record to dead-letter storage.
	 *
	 * @param FailedJob $failed_job Failed job entity
	 * @return int Persisted failed job ID
	 */
	public function save(FailedJob $failed_job): int;

	/**
	 * Find a failed job record by ID.
	 *
	 * @param int $id Failed job ID
	 * @return FailedJob|null
	 */
	public function find_by_id(int $id): ?FailedJob;

	/**
	 * List failed jobs ordered by failed_at descending.
	 *
	 * @param int $limit Maximum number of records to return
	 * @return array<int, FailedJob>
	 */
	public function find_all(int $limit = 50): array;

	/**
	 * Delete a failed job record by ID.
	 *
	 * @param int $id Failed job ID
	 * @return void
	 */
	public function delete_by_id(int $id): void;
}
