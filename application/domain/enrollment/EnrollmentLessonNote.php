<?php

namespace app\domain\enrollment;

use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing a student's personal notes on a lesson within an enrollment.
 */
final class EnrollmentLessonNote
{
	private ?int $id = null;
	private int $enrollment_id;
	private int $lesson_id;
	private string $content = '';
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;

	/**
	 * Private constructor.
	 */
	private function __construct()
	{
	}

	/**
	 * Create an EnrollmentLessonNote domain entity.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @param int $lesson_id Course lesson ID
	 * @param string $content Note content
	 * @param int|null $id Note ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 * @throws ValidationException When IDs are invalid
	 */
	public static function create(
		int $enrollment_id,
		int $lesson_id,
		string $content = '',
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		if ($enrollment_id <= 0 || $lesson_id <= 0) {
			throw new ValidationException("Enrollment ID and Lesson ID must be positive integers");
		}

		$note = new self();
		$note->id = $id;
		$note->enrollment_id = $enrollment_id;
		$note->lesson_id = $lesson_id;
		$note->content = $content;
		$note->created_at = $created_at ?? new DateTime();
		$note->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);

		return $note;
	}

	/**
	 * Update the note content.
	 *
	 * @param string $content New note text
	 * @return void
	 */
	public function update_content(string $content): void
	{
		$this->content = $content;
		$this->updated_at = new DateTime();
	}

	/**
	 * Get the note ID.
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
	 * Get the note content.
	 *
	 * @return string
	 */
	public function get_content(): string
	{
		return $this->content;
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
