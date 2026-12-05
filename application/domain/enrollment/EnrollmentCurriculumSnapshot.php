<?php

namespace app\domain\enrollment;

use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Immutable domain entity representing the mandatory curriculum snapshot at purchase time.
 */
final class EnrollmentCurriculumSnapshot
{
	private ?int $id = null;
	private int $enrollment_id;
	private int $course_id;
	private ?int $class_id = null;
	private int $snapshot_version = 1;
	private int $total_required_modules = 0;
	private int $total_required_lessons = 0;
	private int $total_required_blocks = 0;
	private array $curriculum_snapshot = [];
	private ?DateTime $created_at = null;

	/**
	 * Create an immutable EnrollmentCurriculumSnapshot domain entity.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @param int $course_id Course ID
	 * @param int|null $class_id Optional class ID
	 * @param array<string, mixed> $curriculum_snapshot Structured curriculum tree
	 * @param int $snapshot_version Snapshot schema version
	 * @param int|null $total_required_modules Optional precomputed module count
	 * @param int|null $total_required_lessons Optional precomputed lesson count
	 * @param int|null $total_required_blocks Optional precomputed block count
	 * @param int|null $id Snapshot ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @return self
	 * @throws ValidationException When IDs are invalid
	 */
	public static function create(
		int $enrollment_id,
		int $course_id,
		?int $class_id,
		array $curriculum_snapshot,
		int $snapshot_version = 1,
		?int $total_required_modules = null,
		?int $total_required_lessons = null,
		?int $total_required_blocks = null,
		?int $id = null,
		?DateTime $created_at = null
	): self
	{
		if ($enrollment_id <= 0 || $course_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$modules = is_array($curriculum_snapshot['modules'] ?? null) ? $curriculum_snapshot['modules'] : [];
		$counted_modules = 0;
		$counted_lessons = 0;
		$counted_blocks = 0;

		foreach ($modules as $module_item) {
			$counted_modules++;
			$lessons = is_array($module_item['lessons'] ?? null) ? $module_item['lessons'] : [];
			foreach ($lessons as $lesson_item) {
				$counted_lessons++;
				$blocks = is_array($lesson_item['blocks'] ?? null) ? $lesson_item['blocks'] : [];
				$counted_blocks += count($blocks);
			}
		}

		$snapshot = new self();
		$snapshot->id = $id;
		$snapshot->enrollment_id = $enrollment_id;
		$snapshot->course_id = $course_id;
		$snapshot->class_id = $class_id !== null && $class_id > 0 ? $class_id : null;
		$snapshot->snapshot_version = $snapshot_version > 0 ? $snapshot_version : 1;
		$snapshot->curriculum_snapshot = $curriculum_snapshot;
		$snapshot->total_required_modules = $total_required_modules ?? $counted_modules;
		$snapshot->total_required_lessons = $total_required_lessons ?? $counted_lessons;
		$snapshot->total_required_blocks = $total_required_blocks ?? $counted_blocks;
		$snapshot->created_at = $created_at ?? new DateTime();

		return $snapshot;
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_enrollment_id(): int
	{
		return $this->enrollment_id;
	}

	public function get_course_id(): int
	{
		return $this->course_id;
	}

	public function get_class_id(): ?int
	{
		return $this->class_id;
	}

	public function get_snapshot_version(): int
	{
		return $this->snapshot_version;
	}

	public function get_total_required_modules(): int
	{
		return $this->total_required_modules;
	}

	public function get_total_required_lessons(): int
	{
		return $this->total_required_lessons;
	}

	public function get_total_required_blocks(): int
	{
		return $this->total_required_blocks;
	}

	/**
	 * Get the full curriculum snapshot structure.
	 *
	 * @return array<string, mixed>
	 */
	public function get_curriculum_snapshot(): array
	{
		return $this->curriculum_snapshot;
	}

	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}
}
