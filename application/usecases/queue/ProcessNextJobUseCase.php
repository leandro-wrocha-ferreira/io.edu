<?php

namespace app\usecases\queue;

use app\domain\exceptions\ValidationException;
use app\domain\queue\FailedJob;
use app\domain\queue\Job;
use app\domain\queue\repositories\FailedJobRepositoryInterface;
use app\domain\queue\repositories\JobRepositoryInterface;
use app\domain\queue\value_objects\QueueName;
use app\infrastructure\queue\JobRegistryInterface;

/**
 * Use case for claiming and executing the next available background job.
 */
class ProcessNextJobUseCase
{
	private JobRepositoryInterface $job_repository;
	private FailedJobRepositoryInterface $failed_job_repository;
	private JobRegistryInterface $job_registry;

	/**
	 * Constructor.
	 *
	 * @param JobRepositoryInterface $job_repository Job repository
	 * @param FailedJobRepositoryInterface $failed_job_repository Failed job repository
	 * @param JobRegistryInterface $job_registry Job handler registry
	 */
	public function __construct(
		JobRepositoryInterface $job_repository,
		FailedJobRepositoryInterface $failed_job_repository,
		JobRegistryInterface $job_registry
	)
	{
		$this->job_repository = $job_repository;
		$this->failed_job_repository = $failed_job_repository;
		$this->job_registry = $job_registry;
	}

	/**
	 * Claim and process the next eligible job respecting queue priority order.
	 *
	 * @param array<int, QueueName|string> $queues Queues ordered by priority (defaults to high, default, low)
	 * @param int $reserve_timeout_seconds Stale lock recovery threshold in seconds
	 * @param int $base_delay_seconds Base delay in seconds for exponential backoff
	 * @return bool True when a job was claimed and handled, false when queues were empty
	 */
	public function execute(
		array $queues = [],
		int $reserve_timeout_seconds = 300,
		int $base_delay_seconds = 30
	): bool
	{
		$normalized_queues = $this->normalize_queues($queues);
		$job = $this->job_repository->claim_next($normalized_queues, $reserve_timeout_seconds);

		if ($job === null) {
			return false;
		}

		if ($job->get_attempts() > $job->get_max_attempts()) {
			$this->move_to_failed($job, 'Job exceeded maximum attempts after stale lock timeout');
			return true;
		}

		if (!$job->has_valid_payload() || trim($job->get_job_class()) === '') {
			$this->move_to_failed($job, 'Invalid job payload: unable to decode JSON payload or missing job class');
			return true;
		}

		if (!$this->job_registry->has($job->get_job_class())) {
			$this->move_to_failed($job, 'Job handler not registered: ' . $job->get_job_class());
			return true;
		}

		try {
			$handler = $this->job_registry->resolve($job->get_job_class());
			$handler->handle($job->get_payload());
			$this->job_repository->delete_by_id((int) $job->get_id());
		} catch (ValidationException $validation_exception) {
			$this->move_to_failed($job, $this->format_exception($validation_exception));
		} catch (\Throwable $throwable) {
			$error_message = $this->format_exception($throwable);
			if ($job->can_retry()) {
				$next_available_at = $job->calculate_next_available_at($base_delay_seconds);
				$this->job_repository->release_for_retry(
					(int) $job->get_id(),
					$next_available_at,
					$error_message
				);
			} else {
				$this->move_to_failed($job, $error_message);
			}
		}

		return true;
	}

	/**
	 * Normalize queue priority inputs to QueueName instances.
	 *
	 * @param array<int, QueueName|string> $queues Raw queue names or Value Objects
	 * @return array<int, QueueName>
	 */
	private function normalize_queues(array $queues): array
	{
		if (empty($queues)) {
			return [
				QueueName::high(),
				QueueName::default(),
				QueueName::low(),
			];
		}

		$normalized = [];
		foreach ($queues as $queue) {
			$normalized[] = $queue instanceof QueueName ? $queue : new QueueName((string) $queue);
		}

		return $normalized;
	}

	/**
	 * Persist a dead-letter record and delete the active job from the queue.
	 *
	 * @param Job $job Failed job entity
	 * @param string $exception_message Formatted error message and trace
	 * @return void
	 */
	private function move_to_failed(Job $job, string $exception_message): void
	{
		$failed_job = FailedJob::from_job($job, $exception_message);
		$this->failed_job_repository->save($failed_job);

		if ($job->get_id() !== null) {
			$this->job_repository->delete_by_id((int) $job->get_id());
		}
	}

	/**
	 * Format an exception or throwable into a diagnostic string.
	 *
	 * @param \Throwable $throwable Caught throwable
	 * @return string
	 */
	private function format_exception(\Throwable $throwable): string
	{
		return get_class($throwable) . ': ' . $throwable->getMessage() . "\n" . $throwable->getTraceAsString();
	}
}
