<?php

namespace app\domain\queue;

use app\domain\exceptions\ValidationException;
use app\domain\queue\value_objects\JobPayload;
use app\domain\queue\value_objects\QueueName;
use DateTime;

/**
 * Domain entity representing a queued background job.
 */
final class Job
{
	private ?int $id = null;
	private QueueName $queue;
	private string $job_class;
	private JobPayload $payload;
	private int $attempts = 0;
	private int $max_attempts = 3;
	private ?string $last_error = null;
	private DateTime $available_at;
	private ?DateTime $reserved_at = null;
	private DateTime $created_at;
	private ?string $corrupted_payload = null;

	/**
	 * Create a Job domain entity.
	 *
	 * @param QueueName|string $queue Target queue name
	 * @param string $job_class Job handler class name or canonical identifier
	 * @param JobPayload|array<string, mixed> $payload Job payload data
	 * @param int $max_attempts Maximum retry attempts allowed
	 * @param int $attempts Number of attempts already executed
	 * @param string|null $last_error Last recorded failure message
	 * @param DateTime|null $available_at Timestamp when the job becomes eligible
	 * @param DateTime|null $reserved_at Timestamp when the job was reserved by a worker
	 * @param int|null $id Persisted job ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param string|null $corrupted_payload Optional raw corrupted payload when reconstructing broken DB rows
	 * @return self
	 * @throws ValidationException When invariants fail on a valid job creation
	 */
	public static function create(
		QueueName|string $queue,
		string $job_class,
		JobPayload|array $payload,
		int $max_attempts = 3,
		int $attempts = 0,
		?string $last_error = null,
		?DateTime $available_at = null,
		?DateTime $reserved_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?string $corrupted_payload = null
	): self
	{
		$clean_job_class = trim($job_class);
		if ($corrupted_payload === null && $clean_job_class === '') {
			throw new ValidationException("Job class cannot be empty");
		}

		if ($max_attempts < 1) {
			throw new ValidationException("Max attempts must be greater than zero");
		}

		$job = new self();
		$job->id = $id;
		$job->queue = $queue instanceof QueueName ? $queue : new QueueName($queue);
		$job->job_class = $clean_job_class;
		$job->payload = $payload instanceof JobPayload ? $payload : new JobPayload($payload);
		$job->attempts = max(0, $attempts);
		$job->max_attempts = $max_attempts;
		$job->last_error = $last_error;
		$job->available_at = $available_at ?? new DateTime();
		$job->reserved_at = $reserved_at;
		$job->created_at = $created_at ?? new DateTime();
		$job->corrupted_payload = $corrupted_payload;

		return $job;
	}

	/**
	 * Determine whether the job can be retried after a failure.
	 *
	 * @return bool
	 */
	public function can_retry(): bool
	{
		return $this->attempts < $this->max_attempts;
	}

	/**
	 * Determine whether the job payload decoded cleanly.
	 *
	 * @return bool
	 */
	public function has_valid_payload(): bool
	{
		return $this->corrupted_payload === null;
	}

	/**
	 * Calculate the next available timestamp using exponential backoff.
	 *
	 * Formula: delay_seconds = base_delay * (2 ** (attempts - 1))
	 *
	 * @param int $base_delay_seconds Base delay in seconds (default 30)
	 * @return DateTime
	 */
	public function calculate_next_available_at(int $base_delay_seconds = 30): DateTime
	{
		$exponent = max(0, $this->attempts - 1);
		$delay_seconds = max(1, $base_delay_seconds) * (2 ** $exponent);

		$next_available = new DateTime();
		$next_available->modify("+{$delay_seconds} seconds");

		return $next_available;
	}

	/**
	 * Mark the job as reserved by a worker and increment attempts.
	 *
	 * @param DateTime|null $reserved_at Reservation timestamp
	 * @return void
	 */
	public function reserve(?DateTime $reserved_at = null): void
	{
		$this->reserved_at = $reserved_at ?? new DateTime();
		$this->attempts++;
	}

	/**
	 * Release the job back into the queue for a future retry attempt.
	 *
	 * @param DateTime $available_at Scheduled retry timestamp
	 * @param string $error_message Error description from the failed attempt
	 * @return void
	 */
	public function release_for_retry(DateTime $available_at, string $error_message): void
	{
		$this->reserved_at = null;
		$this->available_at = $available_at;
		$this->last_error = $error_message;
	}

	/**
	 * Record final failure message on the job entity.
	 *
	 * @param string $error_message Error description
	 * @return void
	 */
	public function mark_failed(string $error_message): void
	{
		$this->last_error = $error_message;
	}

	/**
	 * Get the persisted job ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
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
	 * Get the target job handler class name.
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
	 * Get the raw payload string (corrupted JSON string or serialized payload).
	 *
	 * @return string
	 */
	public function get_raw_payload(): string
	{
		return $this->corrupted_payload ?? (string) $this->payload;
	}

	/**
	 * Get the number of attempts executed so far.
	 *
	 * @return int
	 */
	public function get_attempts(): int
	{
		return $this->attempts;
	}

	/**
	 * Get the maximum number of allowed attempts.
	 *
	 * @return int
	 */
	public function get_max_attempts(): int
	{
		return $this->max_attempts;
	}

	/**
	 * Get the last recorded error message.
	 *
	 * @return string|null
	 */
	public function get_last_error(): ?string
	{
		return $this->last_error;
	}

	/**
	 * Get the timestamp when the job is available for execution.
	 *
	 * @return DateTime
	 */
	public function get_available_at(): DateTime
	{
		return $this->available_at;
	}

	/**
	 * Get the timestamp when the job was reserved.
	 *
	 * @return DateTime|null
	 */
	public function get_reserved_at(): ?DateTime
	{
		return $this->reserved_at;
	}

	/**
	 * Get the job creation timestamp.
	 *
	 * @return DateTime
	 */
	public function get_created_at(): DateTime
	{
		return $this->created_at;
	}
}
