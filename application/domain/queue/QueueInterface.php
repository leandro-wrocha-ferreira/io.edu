<?php

namespace app\domain\queue;

use app\domain\queue\value_objects\QueueName;

/**
 * Port interface for dispatching background jobs onto an asynchronous queue.
 */
interface QueueInterface
{
	/**
	 * Dispatch a job for immediate execution on the specified queue.
	 *
	 * @param string $job_class Job handler class name or canonical identifier
	 * @param array<string, mixed> $payload Serializable job payload data
	 * @param QueueName|null $queue Target priority queue (defaults to 'default')
	 * @param int $max_attempts Maximum attempts before moving to dead-letter
	 * @return int Persisted job ID
	 */
	public function dispatch(
		string $job_class,
		array $payload,
		?QueueName $queue = null,
		int $max_attempts = 3
	): int;

	/**
	 * Dispatch a job scheduled for execution after a delay in seconds.
	 *
	 * @param string $job_class Job handler class name or canonical identifier
	 * @param array<string, mixed> $payload Serializable job payload data
	 * @param int $delay_seconds Delay in seconds (>= 0)
	 * @param QueueName|null $queue Target priority queue (defaults to 'default')
	 * @param int $max_attempts Maximum attempts before moving to dead-letter
	 * @return int Persisted job ID
	 */
	public function dispatch_delayed(
		string $job_class,
		array $payload,
		int $delay_seconds,
		?QueueName $queue = null,
		int $max_attempts = 3
	): int;
}
