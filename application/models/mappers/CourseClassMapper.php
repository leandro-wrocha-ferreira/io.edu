<?php

namespace app\models\mappers;

use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\models\dtos\CourseClassDatabase;

/**
 * Mapper for converting between raw database DTOs and CourseClass domain entities.
 */
class CourseClassMapper
{
	/**
	 * Convert a raw database DTO into a CourseClass domain entity.
	 *
	 * @param CourseClassDatabase $row Raw database row DTO
	 * @return CourseClass
	 */
	public static function to_entity(CourseClassDatabase $row): CourseClass
	{
		return CourseClass::create(
			$row->course_id,
			$row->name,
			$row->description,
			new ClassStatus($row->status),
			new EnrollmentLimit($row->enrollment_limit_type, $row->max_students),
			$row->enrollment_starts_at,
			$row->enrollment_ends_at,
			$row->starts_at,
			$row->ends_at,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at,
			$row->course_title
		);
	}

	/**
	 * Convert multiple raw database rows into an array of CourseClass entities.
	 *
	 * @param array<array<string, mixed>> $rows
	 * @return array<CourseClass>
	 */
	public static function to_entities(array $rows): array
	{
		if (empty($rows)) {
			return [];
		}

		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new CourseClassDatabase($row));
		}

		return $entities;
	}

	/**
	 * Map a CourseClass entity to a database array for record creation.
	 *
	 * @param CourseClass $course_class
	 * @return array<string, mixed>
	 */
	public static function to_database_create(CourseClass $course_class): array
	{
		$limit = $course_class->get_enrollment_limit();

		return [
			'course_id' => $course_class->get_course_id(),
			'name' => $course_class->get_name(),
			'description' => $course_class->get_description(),
			'status' => (string) $course_class->get_status(),
			'enrollment_limit_type' => $limit->get_type(),
			'max_students' => $limit->get_max_students(),
			'enrollment_starts_at' => $course_class->get_enrollment_starts_at() ? $course_class->get_enrollment_starts_at()->format('Y-m-d H:i:s') : null,
			'enrollment_ends_at' => $course_class->get_enrollment_ends_at() ? $course_class->get_enrollment_ends_at()->format('Y-m-d H:i:s') : null,
			'starts_at' => $course_class->get_starts_at() ? $course_class->get_starts_at()->format('Y-m-d H:i:s') : null,
			'ends_at' => $course_class->get_ends_at() ? $course_class->get_ends_at()->format('Y-m-d H:i:s') : null,
		];
	}

	/**
	 * Map a CourseClass entity to a database array for record update.
	 *
	 * @param CourseClass $course_class
	 * @return array<string, mixed>
	 */
	public static function to_database_update(CourseClass $course_class): array
	{
		$data = self::to_database_create($course_class);
		$data['deleted_at'] = $course_class->get_deleted_at() ? $course_class->get_deleted_at()->format('Y-m-d H:i:s') : null;

		return $data;
	}
}
