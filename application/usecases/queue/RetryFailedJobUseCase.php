<?php

namespace app\usecases\queue;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\queue\QueueInterface;
use app\domain\queue\repositories\FailedJobRepositoryInterface;
use app\infrastructure\database\TransactionInterface;

/**
 * Use case for re-queueing failed dead-letter jobs back into active processing.
 */
class RetryFailedJobUseCase
{
	private FailedJobRepositoryInterface $failed_job_repository;
	private QueueInterface $queue;
	private TransactionInterface $transaction;

	/**
	 * Constructor.
	 *
	 * @param FailedJobRepositoryInterface $failed_job_repository Failed job repository
	 * @param QueueInterface $queue Queue dispatcher port
	 * @param TransactionInterface $transaction Database transaction manager
	 */
	public function __construct(
		FailedJobRepositoryInterface $failed_job_repository,
		QueueInterface $queue,
		TransactionInterface $transaction
	)
	{
		$this->failed_job_repository = $failed_job_repository;
		$this->queue = $queue;
		$this->transaction = $transaction;
	}

	/**
	 * Re-enqueue a specific failed job by ID or all failed jobs when 'all' is provided.
	 *
	 * @param int|string|null $target Failed job ID or 'all'
	 * @return int Number of jobs re-enqueued
	 * @throws NotFoundException When the specified failed job ID does not exist
	 * @throws ValidationException When target is invalid
	 */
	public function execute(int|string|null $target): int
	{
		if (is_string($target) && strtolower(trim($target)) === 'all') {
			return $this->retry_all();
		}

		if ($target === null || !is_numeric($target) || (int) $target <= 0) {
			throw new ValidationException("Invalid failed job target");
		}

		$failed_job = $this->failed_job_repository->find_by_id((int) $target);
		if ($failed_job === null) {
			throw new NotFoundException("Failed job not found");
		}

		$this->transaction->run(function () use ($failed_job): void {
			$this->queue->dispatch(
				$failed_job->get_job_class(),
				$failed_job->get_payload()->to_array(),
				$failed_job->get_queue()
			);
			$this->failed_job_repository->delete_by_id((int) $failed_job->get_id());
		});

		return 1;
	}

	/**
	 * Re-enqueue all failed jobs atomically.
	 *
	 * @return int Number of jobs re-enqueued
	 */
	private function retry_all(): int
	{
		$failed_jobs = $this->failed_job_repository->find_all(1000);
		if (empty($failed_jobs)) {
			return 0;
		}

		$this->transaction->run(function () use ($failed_jobs): void {
			foreach ($failed_jobs as $failed_job) {
				$this->queue->dispatch(
					$failed_job->get_job_class(),
					$failed_job->get_payload()->to_array(),
					$failed_job->get_queue()
				);
				$this->failed_job_repository->delete_by_id((int) $failed_job->get_id());
			}
		});

		return count($failed_jobs);
	}
}
