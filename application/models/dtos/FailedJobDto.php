<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw failed_jobs table record.
 */
final class FailedJobDto
{
	public int $id;
	public ?int $original_job_id;
	public string $queue;
	public string $job_class;
	/** @var array<string, mixed> */
	public array $payload;
	public int $attempts;
	public string $exception;
	public DateTime $failed_at;
	public DateTime $created_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->original_job_id = isset($data['original_job_id']) && $data['original_job_id'] !== '' ? (int) $data['original_job_id'] : null;
		$this->queue = (string) $data['queue'];
		$this->job_class = (string) $data['job_class'];

		$decoded = is_string($data['payload'])
			? json_decode($data['payload'], true)
			: $data['payload'];
		$this->payload = is_array($decoded) ? $decoded : [];

		$this->attempts = (int) $data['attempts'];
		$this->exception = (string) $data['exception'];
		$this->failed_at = !empty($data['failed_at']) ? new DateTime((string) $data['failed_at']) : new DateTime();
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
	}
}
