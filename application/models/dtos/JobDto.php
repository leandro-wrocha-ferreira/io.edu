<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw jobs table record.
 */
final class JobDto
{
	public int $id;
	public string $queue;
	public string $job_class;
	/** @var array<string, mixed> */
	public array $payload;
	public string $raw_payload;
	public bool $payload_is_valid;
	public int $attempts;
	public int $max_attempts;
	public ?string $last_error;
	public DateTime $available_at;
	public ?DateTime $reserved_at;
	public DateTime $created_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->queue = (string) $data['queue'];
		$this->job_class = (string) $data['job_class'];

		if (is_array($data['payload'])) {
			$this->payload = $data['payload'];
			$this->raw_payload = json_encode($data['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
			$this->payload_is_valid = true;
		} else {
			$raw_string = (string) $data['payload'];
			$decoded = json_decode($raw_string, true);
			if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
				$this->payload = $decoded;
				$this->raw_payload = $raw_string;
				$this->payload_is_valid = true;
			} else {
				$this->payload = [];
				$this->raw_payload = $raw_string;
				$this->payload_is_valid = false;
			}
		}

		$this->attempts = (int) $data['attempts'];
		$this->max_attempts = (int) $data['max_attempts'];
		$this->last_error = !empty($data['last_error']) ? (string) $data['last_error'] : null;
		$this->available_at = !empty($data['available_at']) ? new DateTime((string) $data['available_at']) : new DateTime();
		$this->reserved_at = !empty($data['reserved_at']) ? new DateTime((string) $data['reserved_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
	}
}
