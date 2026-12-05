<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw enrollments record.
 */
final class EnrollmentDatabase
{
	public int $id;
	public int $user_id;
	public int $course_id;
	public ?int $class_id;
	public ?int $order_id;
	public ?int $subscription_id;
	public string $origin;
	public string $status;
	public ?DateTime $starts_at;
	public ?DateTime $expires_at;
	public ?DateTime $activated_at;
	public ?DateTime $suspended_at;
	public ?DateTime $canceled_at;
	public DateTime $created_at;
	public ?DateTime $updated_at;
	public ?DateTime $deleted_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->user_id = (int) $data['user_id'];
		$this->course_id = (int) $data['course_id'];
		$this->class_id = isset($data['class_id']) && $data['class_id'] !== '' ? (int) $data['class_id'] : null;
		$this->order_id = isset($data['order_id']) && $data['order_id'] !== '' ? (int) $data['order_id'] : null;
		$this->subscription_id = isset($data['subscription_id']) && $data['subscription_id'] !== '' ? (int) $data['subscription_id'] : null;
		$this->origin = (string) $data['origin'];
		$this->status = (string) $data['status'];
		$this->starts_at = !empty($data['starts_at']) ? new DateTime((string) $data['starts_at']) : null;
		$this->expires_at = !empty($data['expires_at']) ? new DateTime((string) $data['expires_at']) : null;
		$this->activated_at = !empty($data['activated_at']) ? new DateTime((string) $data['activated_at']) : null;
		$this->suspended_at = !empty($data['suspended_at']) ? new DateTime((string) $data['suspended_at']) : null;
		$this->canceled_at = !empty($data['canceled_at']) ? new DateTime((string) $data['canceled_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
