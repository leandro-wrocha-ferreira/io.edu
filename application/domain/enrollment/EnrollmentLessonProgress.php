<?php

namespace app\domain\enrollment;

use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing a student's progress on a specific lesson within an enrollment.
 */
final class EnrollmentLessonProgress
{
	private ?int $id = null;
	private int $enrollment_id;
	private int $lesson_id;
	private bool $is_completed = false;
	private ?DateTime $completed_at = null;
	private int $watched_seconds = 0;
	private ?DateTime $last_accessed_at = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;

	/**
	 * Private constructor.
	 */
	private function __construct()
	{
	}

	/**
	 * Create an EnrollmentLessonProgress domain entity.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @param int $lesson_id Course lesson ID
	 * @param bool $is_completed Whether the lesson is marked completed
	 * @param DateTime|null $completed_at Completion timestamp
	 * @param int $watched_seconds Last recorded playback position in seconds
	 * @param DateTime|null $last_accessed_at Last access timestamp
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 * @throws ValidationException When IDs are invalid
	 */
	public static function create(
		int $enrollment_id,
		int $lesson_id,
		bool $is_completed = false,
		?DateTime $completed_at = null,
		int $watched_seconds = 0,
		?DateTime $last_accessed_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		if ($enrollment_id <= 0 || $lesson_id <= 0) {
			throw new ValidationException("Enrollment ID and Lesson ID must be positive integers");
		}

		$progress = new self();
		$progress->id = $id;
		$progress->enrollment_id = $enrollment_id;
		$progress->lesson_id = $lesson_id;
		$progress->is_completed = $is_completed;
		$progress->completed_at = $is_completed ? ($completed_at ?? new DateTime()) : null;
		$progress->watched_seconds = max(0, $watched_seconds);
		$progress->last_accessed_at = $last_accessed_at ?? new DateTime();
		$progress->created_at = $created_at ?? new DateTime();
		$progress->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);

		return $progress;
	}

	/**
	 * Mark this lesson as completed.
	 *
	 * @return void
	 */
	public function mark_completed(): void
	{
		if (!$this->is_completed) {
			$this->is_completed = true;
			$this->completed_at = new DateTime();
		}
		$this->last_accessed_at = new DateTime();
		$this->updated_at = new DateTime();
	}

	/**
	 * Mark this lesson as incomplete.
	 *
	 * @return void
	 */
	public function mark_incomplete(): void
	{
		$this->is_completed = false;
		$this->completed_at = null;
		$this->last_accessed_at = new DateTime();
		$this->updated_at = new DateTime();
	}

	/**
	 * Update the watched playback time in seconds.
	 *
	 * @param int $seconds Current playback position in seconds
	 * @return void
	 */
	public function update_watched_seconds(int $seconds): void
	{
		$this->watched_seconds = max(0, $seconds);
		$this->last_accessed_at = new DateTime();
		$this->updated_at = new DateTime();
	}

	/**
	 * Get the progress record ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get the enrollment ID.
	 *
	 * @return int
	 */
	public function get_enrollment_id(): int
	{
		return $this->enrollment_id;
	}

	/**
	 * Get the lesson ID.
	 *
	 * @return int
	 */
	public function get_lesson_id(): int
	{
		return $this->lesson_id;
	}

	/**
	 * Check whether the lesson is completed.
	 *
	 * @return bool
	 */
	public function is_completed(): bool
	{
		return $this->is_completed;
	}

	/**
	 * Get the completion timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_completed_at(): ?DateTime
	{
		return $this->completed_at;
	}

	/**
	 * Get the watched seconds.
	 *
	 * @return int
	 */
	public function get_watched_seconds(): int
	{
		return $this->watched_seconds;
	}

	/**
	 * Get the last accessed timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_last_accessed_at(): ?DateTime
	{
		return $this->last_accessed_at;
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
}
