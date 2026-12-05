<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw enrollment_curriculum_snapshots record.
 */
final class EnrollmentCurriculumSnapshotDatabase
{
	public int $id;
	public int $enrollment_id;
	public int $course_id;
	public ?int $class_id;
	public int $snapshot_version;
	public int $total_required_modules;
	public int $total_required_lessons;
	public int $total_required_blocks;
	public array $curriculum_snapshot;
	public DateTime $created_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->enrollment_id = (int) $data['enrollment_id'];
		$this->course_id = (int) $data['course_id'];
		$this->class_id = isset($data['class_id']) && $data['class_id'] !== '' ? (int) $data['class_id'] : null;
		$this->snapshot_version = (int) ($data['snapshot_version'] ?? 1);
		$this->total_required_modules = (int) ($data['total_required_modules'] ?? 0);
		$this->total_required_lessons = (int) ($data['total_required_lessons'] ?? 0);
		$this->total_required_blocks = (int) ($data['total_required_blocks'] ?? 0);

		$decoded = is_string($data['curriculum_snapshot'])
			? json_decode($data['curriculum_snapshot'], true)
			: $data['curriculum_snapshot'];
		$this->curriculum_snapshot = is_array($decoded) ? $decoded : [];
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
	}
}
