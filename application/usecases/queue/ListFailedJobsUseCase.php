<?php

namespace app\usecases\queue;

use app\domain\queue\FailedJob;
use app\domain\queue\repositories\FailedJobRepositoryInterface;

/**
 * Use case for listing failed dead-letter jobs for operational inspection.
 */
class ListFailedJobsUseCase
{
	private FailedJobRepositoryInterface $failed_job_repository;

	/**
	 * Constructor.
	 *
	 * @param FailedJobRepositoryInterface $failed_job_repository Failed job repository
	 */
	public function __construct(FailedJobRepositoryInterface $failed_job_repository)
	{
		$this->failed_job_repository = $failed_job_repository;
	}

	/**
	 * List failed jobs ordered by failure timestamp descending.
	 *
	 * @param int $limit Maximum number of failed jobs to retrieve
	 * @return array<int, FailedJob>
	 */
	public function execute(int $limit = 50): array
	{
		return $this->failed_job_repository->find_all($limit);
	}
}
