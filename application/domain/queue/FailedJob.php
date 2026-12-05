<?php

namespace app\domain\queue;

use app\domain\queue\value_objects\JobPayload;
use app\domain\queue\value_objects\QueueName;
use DateTime;

/**
 * Domain entity representing a dead-letter failed job record.
 */
final class FailedJob
{
	private ?int $id = null;
	private ?int $original_job_id = null;
	private QueueName $queue;
	private string $job_class;
	private JobPayload $payload;
	private int $attempts = 0;
	private string $exception;
	private DateTime $failed_at;
	private DateTime $created_at;

	/**
	 * Create a FailedJob domain entity.
	 *
	 * @param QueueName|string $queue Queue name
	 * @param string $job_class Job class or identifier
	 * @param JobPayload|array<string, mixed> $payload Job payload data
	 * @param int $attempts Number of executed attempts
	 * @param string $exception Failure exception message and trace
	 * @param int|null $original_job_id Original ID from jobs table
	 * @param DateTime|null $failed_at Timestamp of definitive failure
	 * @param int|null $id Persisted failed job ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @return self
	 */
	public static function create(
		QueueName|string $queue,
		string $job_class,
		JobPayload|array $payload,
		int $attempts,
		string $exception,
		?int $original_job_id = null,
		?DateTime $failed_at = null,
		?int $id = null,
		?DateTime $created_at = null
	): self
	{
		$failed_job = new self();
		$failed_job->id = $id;
		$failed_job->original_job_id = $original_job_id;
		$failed_job->queue = $queue instanceof QueueName ? $queue : new QueueName($queue);
		$failed_job->job_class = trim($job_class);
		$failed_job->payload = $payload instanceof JobPayload ? $payload : new JobPayload($payload);
		$failed_job->attempts = max(0, $attempts);
		$failed_job->exception = $exception;
		$failed_job->failed_at = $failed_at ?? new DateTime();
		$failed_job->created_at = $created_at ?? new DateTime();

		return $failed_job;
	}

	/**
	 * Create a FailedJob entity from a failed Job entity.
	 *
	 * @param Job $job Source job entity
	 * @param string $exception_trace Exception message and stack trace
	 * @return self
	 */
	public static function from_job(Job $job, string $exception_trace): self
	{
		$payload = $job->has_valid_payload()
			? $job->get_payload()
			: new JobPayload(['raw' => $job->get_raw_payload()]);

		return self::create(
			$job->get_queue(),
			$job->get_job_class(),
			$payload,
			$job->get_attempts(),
			$exception_trace,
			$job->get_id(),
			new DateTime()
		);
	}

	/**
	 * Get the failed job ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get the original job ID from the jobs table.
	 *
	 * @return int|null
	 */
	public function get_original_job_id(): ?int
	{
		return $this->original_job_id;
	}

	/**
	 * Get the queue name Value Object.
	 *
	 * @return QueueName
	 */
	public function get_queue(): QueueName
	{
		return $this->queue;
	}

	/**
	 * Get the job handler class name.
	 *
	 * @return string
	 */
	public function get_job_class(): string
	{
		return $this->job_class;
	}

	/**
	 * Get the job payload Value Object.
	 *
	 * @return JobPayload
	 */
	public function get_payload(): JobPayload
	{
		return $this->payload;
	}

	/**
	 * Get the number of attempts executed before moving to dead-letter.
	 *
	 * @return int
	 */
	public function get_attempts(): int
	{
		return $this->attempts;
	}

	/**
	 * Get the exception description and stack trace.
	 *
	 * @return string
	 */
	public function get_exception(): string
	{
		return $this->exception;
	}

	/**
	 * Get the timestamp when the job definitively failed.
	 *
	 * @return DateTime
	 */
	public function get_failed_at(): DateTime
	{
		return $this->failed_at;
	}

	/**
	 * Get the record creation timestamp.
	 *
	 * @return DateTime
	 */
	public function get_created_at(): DateTime
	{
		return $this->created_at;
	}
}
