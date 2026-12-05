<?php

namespace app\models\mappers;

use app\domain\enrollment\EnrollmentCurriculumSnapshot;
use app\models\dtos\EnrollmentCurriculumSnapshotDatabase;

/**
 * Mapper for converting between EnrollmentCurriculumSnapshotDatabase DTOs and entities.
 */
class EnrollmentCurriculumSnapshotMapper
{
	/**
	 * Convert a database DTO into an EnrollmentCurriculumSnapshot domain entity.
	 *
	 * @param EnrollmentCurriculumSnapshotDatabase $row Raw database DTO
	 * @return EnrollmentCurriculumSnapshot
	 */
	public static function to_entity(EnrollmentCurriculumSnapshotDatabase $row): EnrollmentCurriculumSnapshot
	{
		return EnrollmentCurriculumSnapshot::create(
			$row->enrollment_id,
			$row->course_id,
			$row->class_id,
			$row->curriculum_snapshot,
			$row->snapshot_version,
			$row->total_required_modules,
			$row->total_required_lessons,
			$row->total_required_blocks,
			$row->id,
			$row->created_at
		);
	}

	/**
	 * Map an EnrollmentCurriculumSnapshot entity to database array for insert.
	 *
	 * @param EnrollmentCurriculumSnapshot $snapshot Snapshot entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(EnrollmentCurriculumSnapshot $snapshot): array
	{
		return [
			'enrollment_id' => $snapshot->get_enrollment_id(),
			'course_id' => $snapshot->get_course_id(),
			'class_id' => $snapshot->get_class_id(),
			'snapshot_version' => $snapshot->get_snapshot_version(),
			'total_required_modules' => $snapshot->get_total_required_modules(),
			'total_required_lessons' => $snapshot->get_total_required_lessons(),
			'total_required_blocks' => $snapshot->get_total_required_blocks(),
			'curriculum_snapshot' => json_encode($snapshot->get_curriculum_snapshot(), JSON_UNESCAPED_UNICODE),
		];
	}
}
