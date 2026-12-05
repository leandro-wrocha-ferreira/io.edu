<?php

namespace app\infrastructure\queue;

use app\domain\exceptions\ValidationException;
use app\domain\queue\Job;
use app\domain\queue\QueueInterface;
use app\domain\queue\repositories\JobRepositoryInterface;
use app\domain\queue\value_objects\JobPayload;
use app\domain\queue\value_objects\QueueName;
use DateTime;

/**
 * MySQL 8.0 queue adapter implementing QueueInterface via JobRepositoryInterface.
 */
class MysqlQueueAdapter implements QueueInterface
{
	private JobRepositoryInterface $job_repository;

	/**
	 * Constructor.
	 *
	 * @param JobRepositoryInterface $job_repository Job repository
	 */
	public function __construct(JobRepositoryInterface $job_repository)
	{
		$this->job_repository = $job_repository;
	}

	/**
	 * {@inheritDoc}
	 */
	public function dispatch(
		string $job_class,
		array $payload,
		?QueueName $queue = null,
		int $max_attempts = 3
	): int
	{
		return $this->dispatch_delayed($job_class, $payload, 0, $queue, $max_attempts);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws ValidationException When delay seconds is negative, max_attempts < 1, or payload is invalid
	 */
	public function dispatch_delayed(
		string $job_class,
		array $payload,
		int $delay_seconds,
		?QueueName $queue = null,
		int $max_attempts = 3
	): int
	{
		if ($delay_seconds < 0) {
			throw new ValidationException("Delay seconds must be zero or positive");
		}

		$target_queue = $queue ?? QueueName::default();
		$job_payload = new JobPayload($payload);

		$available_at = new DateTime();
		if ($delay_seconds > 0) {
			$available_at->modify("+{$delay_seconds} seconds");
		}

		$job = Job::create(
			$target_queue,
			$job_class,
			$job_payload,
			$max_attempts,
			0,
			null,
			$available_at
		);

		return $this->job_repository->enqueue($job);
	}
}
