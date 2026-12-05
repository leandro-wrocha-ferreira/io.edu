<?php

namespace app\domain\notification;

use app\domain\exceptions\ValidationException;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use DateTime;

/**
 * Domain entity representing an announcement published on the notification board.
 */
final class Announcement
{
	private ?int $id = null;
	private int $sender_id;
	private string $title;
	private string $body;
	private AnnouncementPriority $priority;
	private TargetType $target_type;
	private ?int $target_course_id = null;
	private ?int $target_class_id = null;
	private ?int $target_role_id = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;
	private ?string $sender_name = null;
	private ?string $target_course_title = null;
	private ?string $target_class_name = null;
	private ?string $target_role_name = null;

	/**
	 * Create an Announcement domain entity.
	 *
	 * @param int $sender_id Sender user ID
	 * @param string $title Announcement title (1-200 chars)
	 * @param string $body Announcement message body
	 * @param AnnouncementPriority|string $priority Priority Value Object or slug
	 * @param TargetType|string $target_type TargetType Value Object or slug
	 * @param int|null $target_course_id Optional target course ID
	 * @param int|null $target_class_id Optional target class ID
	 * @param int|null $target_role_id Optional target role ID
	 * @param int|null $id Persisted announcement ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Soft delete timestamp
	 * @param string|null $sender_name Optional hydrated sender name
	 * @param string|null $target_course_title Optional hydrated course title
	 * @param string|null $target_class_name Optional hydrated class name
	 * @param string|null $target_role_name Optional hydrated role name
	 * @return self
	 * @throws ValidationException When domain invariants fail
	 */
	public static function create(
		int $sender_id,
		string $title,
		string $body,
		AnnouncementPriority|string $priority,
		TargetType|string $target_type,
		?int $target_course_id = null,
		?int $target_class_id = null,
		?int $target_role_id = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null,
		?string $sender_name = null,
		?string $target_course_title = null,
		?string $target_class_name = null,
		?string $target_role_name = null
	): self
	{
		if ($sender_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$trimmed_title = trim($title);
		if ($trimmed_title === '') {
			throw new ValidationException("Announcement title cannot be empty");
		}
		if (mb_strlen($trimmed_title) > 200) {
			throw new ValidationException("Announcement title cannot exceed 200 characters");
		}

		$trimmed_body = trim($body);
		if ($trimmed_body === '') {
			throw new ValidationException("Announcement body cannot be empty");
		}

		$priority_vo = $priority instanceof AnnouncementPriority ? $priority : new AnnouncementPriority($priority);
		$target_type_vo = $target_type instanceof TargetType ? $target_type : new TargetType($target_type);

		$normalized_course_id = ($target_course_id !== null && $target_course_id > 0) ? $target_course_id : null;
		$normalized_class_id = ($target_class_id !== null && $target_class_id > 0) ? $target_class_id : null;
		$normalized_role_id = ($target_role_id !== null && $target_role_id > 0) ? $target_role_id : null;

		if ($target_type_vo->requires_course_or_class() && $normalized_course_id === null && $normalized_class_id === null) {
			throw new ValidationException("Course or class is required for this target type");
		}

		if ($target_type_vo->requires_admin_role() && $normalized_role_id === null) {
			throw new ValidationException("Administrative role is required for this target type");
		}

		$announcement = new self();
		$announcement->id = $id;
		$announcement->sender_id = $sender_id;
		$announcement->title = $trimmed_title;
		$announcement->body = $trimmed_body;
		$announcement->priority = $priority_vo;
		$announcement->target_type = $target_type_vo;
		$announcement->target_course_id = $normalized_course_id;
		$announcement->target_class_id = $normalized_class_id;
		$announcement->target_role_id = $normalized_role_id;
		$announcement->created_at = $created_at ?? new DateTime();
		$announcement->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$announcement->deleted_at = $deleted_at;
		$announcement->sender_name = $sender_name;
		$announcement->target_course_title = $target_course_title;
		$announcement->target_class_name = $target_class_name;
		$announcement->target_role_name = $target_role_name;

		return $announcement;
	}

	/**
	 * Mark the announcement as soft-deleted.
	 *
	 * @return void
	 */
	public function soft_delete(): void
	{
		$now = new DateTime();
		$this->deleted_at = $now;
		$this->updated_at = $now;
	}

	/**
	 * Check whether the announcement has been soft-deleted.
	 *
	 * @return bool
	 */
	public function is_deleted(): bool
	{
		return $this->deleted_at !== null;
	}

	/**
	 * Get announcement ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get sender user ID.
	 *
	 * @return int
	 */
	public function get_sender_id(): int
	{
		return $this->sender_id;
	}

	/**
	 * Get announcement title.
	 *
	 * @return string
	 */
	public function get_title(): string
	{
		return $this->title;
	}

	/**
	 * Get announcement body.
	 *
	 * @return string
	 */
	public function get_body(): string
	{
		return $this->body;
	}

	/**
	 * Get priority Value Object.
	 *
	 * @return AnnouncementPriority
	 */
	public function get_priority(): AnnouncementPriority
	{
		return $this->priority;
	}

	/**
	 * Get target type Value Object.
	 *
	 * @return TargetType
	 */
	public function get_target_type(): TargetType
	{
		return $this->target_type;
	}

	/**
	 * Get target course ID if scoped by course.
	 *
	 * @return int|null
	 */
	public function get_target_course_id(): ?int
	{
		return $this->target_course_id;
	}

	/**
	 * Get target class ID if scoped by class.
	 *
	 * @return int|null
	 */
	public function get_target_class_id(): ?int
	{
		return $this->target_class_id;
	}

	/**
	 * Get target role ID if scoped by administrative role.
	 *
	 * @return int|null
	 */
	public function get_target_role_id(): ?int
	{
		return $this->target_role_id;
	}

	/**
	 * Get creation timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	/**
	 * Get update timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}

	/**
	 * Get soft delete timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}

	/**
	 * Get hydrated sender display name.
	 *
	 * @return string|null
	 */
	public function get_sender_name(): ?string
	{
		return $this->sender_name;
	}

	/**
	 * Get hydrated target course title.
	 *
	 * @return string|null
	 */
	public function get_target_course_title(): ?string
	{
		return $this->target_course_title;
	}

	/**
	 * Get hydrated target class name.
	 *
	 * @return string|null
	 */
	public function get_target_class_name(): ?string
	{
		return $this->target_class_name;
	}

	/**
	 * Get hydrated target role name.
	 *
	 * @return string|null
	 */
	public function get_target_role_name(): ?string
	{
		return $this->target_role_name;
	}
}
