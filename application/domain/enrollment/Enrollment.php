<?php

namespace app\domain\enrollment;

use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing a student's enrollment in a course (and optional class).
 */
final class Enrollment
{
	private ?int $id = null;
	private int $user_id;
	private int $course_id;
	private ?int $class_id = null;
	private ?int $order_id = null;
	private ?int $subscription_id = null;
	private EnrollmentOrigin $origin;
	private EnrollmentStatus $status;
	private ?DateTime $starts_at = null;
	private ?DateTime $expires_at = null;
	private ?DateTime $activated_at = null;
	private ?DateTime $suspended_at = null;
	private ?DateTime $canceled_at = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;

	/**
	 * Create an Enrollment domain entity.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param EnrollmentOrigin $origin Enrollment origin
	 * @param EnrollmentStatus|null $status Enrollment status
	 * @param int|null $class_id Optional class ID
	 * @param int|null $order_id Optional originating order ID
	 * @param int|null $subscription_id Optional subscription ID
	 * @param DateTime|null $starts_at Access start date
	 * @param DateTime|null $expires_at Access expiration date
	 * @param DateTime|null $activated_at Activation timestamp
	 * @param DateTime|null $suspended_at Suspension timestamp
	 * @param DateTime|null $canceled_at Cancellation timestamp
	 * @param int|null $id Enrollment ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Deletion timestamp
	 * @return self
	 * @throws ValidationException When required IDs are invalid
	 */
	public static function create(
		int $user_id,
		int $course_id,
		EnrollmentOrigin $origin,
		?EnrollmentStatus $status = null,
		?int $class_id = null,
		?int $order_id = null,
		?int $subscription_id = null,
		?DateTime $starts_at = null,
		?DateTime $expires_at = null,
		?DateTime $activated_at = null,
		?DateTime $suspended_at = null,
		?DateTime $canceled_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null
	): self
	{
		if ($user_id <= 0 || $course_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$enrollment = new self();
		$enrollment->id = $id;
		$enrollment->user_id = $user_id;
		$enrollment->course_id = $course_id;
		$enrollment->class_id = $class_id !== null && $class_id > 0 ? $class_id : null;
		$enrollment->order_id = $order_id !== null && $order_id > 0 ? $order_id : null;
		$enrollment->subscription_id = $subscription_id !== null && $subscription_id > 0 ? $subscription_id : null;
		$enrollment->origin = $origin;
		$enrollment->status = $status ?? EnrollmentStatus::pending_payment();
		$enrollment->starts_at = $starts_at;
		$enrollment->expires_at = $expires_at;
		$enrollment->activated_at = $activated_at;
		$enrollment->suspended_at = $suspended_at;
		$enrollment->canceled_at = $canceled_at;
		$enrollment->created_at = $created_at ?? new DateTime();
		$enrollment->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$enrollment->deleted_at = $deleted_at;

		return $enrollment;
	}

	/**
	 * Activate or reactivate the enrollment.
	 *
	 * @param DateTime|null $expires_at Optional expiration date (null for lifetime)
	 * @return void
	 * @throws ConflictException When transition is invalid
	 */
	public function activate(?DateTime $expires_at = null): void
	{
		$current = (string) $this->status;
		if (!in_array($current, [EnrollmentStatus::PENDING_PAYMENT, EnrollmentStatus::SUSPENDED, EnrollmentStatus::ACTIVE], true)) {
			throw new ConflictException("Invalid enrollment status transition");
		}

		$now = new DateTime();
		$this->status = EnrollmentStatus::active();
		if ($this->starts_at === null) {
			$this->starts_at = $now;
		}
		if ($this->activated_at === null) {
			$this->activated_at = $now;
		}
		$this->expires_at = $expires_at;
		$this->suspended_at = null;
		$this->updated_at = $now;
	}

	/**
	 * Suspend an active enrollment (e.g. overdue subscription).
	 *
	 * @return void
	 * @throws ConflictException When transition is invalid
	 */
	public function suspend(): void
	{
		$current = (string) $this->status;
		if (!in_array($current, [EnrollmentStatus::ACTIVE, EnrollmentStatus::SUSPENDED], true)) {
			throw new ConflictException("Invalid enrollment status transition");
		}

		$now = new DateTime();
		$this->status = EnrollmentStatus::suspended();
		$this->suspended_at = $now;
		$this->updated_at = $now;
	}

	/**
	 * Cancel the enrollment.
	 *
	 * @return void
	 * @throws ConflictException When transition is invalid
	 */
	public function cancel(): void
	{
		$current = (string) $this->status;
		if ($current === EnrollmentStatus::REFUNDED) {
			throw new ConflictException("Invalid enrollment status transition");
		}

		$now = new DateTime();
		$this->status = EnrollmentStatus::canceled();
		$this->canceled_at = $now;
		$this->updated_at = $now;
	}

	/**
	 * Expire an active or suspended enrollment.
	 *
	 * @return void
	 * @throws ConflictException When transition is invalid
	 */
	public function expire(): void
	{
		$current = (string) $this->status;
		if (!in_array($current, [EnrollmentStatus::ACTIVE, EnrollmentStatus::SUSPENDED, EnrollmentStatus::EXPIRED], true)) {
			throw new ConflictException("Invalid enrollment status transition");
		}

		$this->status = EnrollmentStatus::expired();
		$this->updated_at = new DateTime();
	}

	/**
	 * Mark the enrollment as refunded (revoking access).
	 *
	 * @return void
	 */
	public function mark_refunded(): void
	{
		$now = new DateTime();
		$this->status = EnrollmentStatus::refunded();
		$this->canceled_at = $this->canceled_at ?? $now;
		$this->updated_at = $now;
	}

	/**
	 * Attach subscription ID to the enrollment.
	 *
	 * @param int $subscription_id Subscription ID
	 * @return void
	 */
	public function attach_subscription(int $subscription_id): void
	{
		if ($subscription_id > 0) {
			$this->subscription_id = $subscription_id;
			$this->updated_at = new DateTime();
		}
	}

	/**
	 * Check whether the enrollment grants active course access right now.
	 *
	 * @param DateTime|null $reference Optional reference timestamp
	 * @return bool
	 */
	public function is_currently_active(?DateTime $reference = null): bool
	{
		if (!$this->status->is_active()) {
			return false;
		}

		if ($this->expires_at === null) {
			return true;
		}

		$now = $reference ?? new DateTime();
		return $this->expires_at > $now;
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_user_id(): int
	{
		return $this->user_id;
	}

	public function get_course_id(): int
	{
		return $this->course_id;
	}

	public function get_class_id(): ?int
	{
		return $this->class_id;
	}

	public function get_order_id(): ?int
	{
		return $this->order_id;
	}

	public function get_subscription_id(): ?int
	{
		return $this->subscription_id;
	}

	public function get_origin(): EnrollmentOrigin
	{
		return $this->origin;
	}

	public function get_status(): EnrollmentStatus
	{
		return $this->status;
	}

	public function get_starts_at(): ?DateTime
	{
		return $this->starts_at;
	}

	public function get_expires_at(): ?DateTime
	{
		return $this->expires_at;
	}

	public function get_activated_at(): ?DateTime
	{
		return $this->activated_at;
	}

	public function get_suspended_at(): ?DateTime
	{
		return $this->suspended_at;
	}

	public function get_canceled_at(): ?DateTime
	{
		return $this->canceled_at;
	}

	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}

	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}
}
