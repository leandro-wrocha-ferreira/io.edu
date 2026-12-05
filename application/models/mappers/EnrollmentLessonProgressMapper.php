<?php

namespace app\models\mappers;

use app\domain\enrollment\EnrollmentLessonProgress;
use app\models\dtos\EnrollmentLessonProgressDatabase;

/**
 * Mapper for converting between EnrollmentLessonProgressDatabase DTOs and entities.
 */
class EnrollmentLessonProgressMapper
{
	/**
	 * Convert a database DTO into an EnrollmentLessonProgress domain entity.
	 *
	 * @param EnrollmentLessonProgressDatabase $row Raw database DTO
	 * @return EnrollmentLessonProgress
	 */
	public static function to_entity(EnrollmentLessonProgressDatabase $row): EnrollmentLessonProgress
	{
		return EnrollmentLessonProgress::create(
			$row->enrollment_id,
			$row->lesson_id,
			$row->is_completed,
			$row->completed_at,
			$row->watched_seconds,
			$row->last_accessed_at,
			$row->id,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Convert an array of raw database rows into EnrollmentLessonProgress entities.
	 *
	 * @param array<array<string, mixed>> $rows Raw database rows
	 * @return array<EnrollmentLessonProgress>
	 */
	public static function to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new EnrollmentLessonProgressDatabase($row));
		}
		return $entities;
	}

	/**
	 * Map an EnrollmentLessonProgress entity to database array for insert.
	 *
	 * @param EnrollmentLessonProgress $progress Progress entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(EnrollmentLessonProgress $progress): array
	{
		return [
			'enrollment_id' => $progress->get_enrollment_id(),
			'lesson_id' => $progress->get_lesson_id(),
			'is_completed' => $progress->is_completed() ? 1 : 0,
			'completed_at' => $progress->get_completed_at()?->format('Y-m-d H:i:s'),
			'watched_seconds' => $progress->get_watched_seconds(),
			'last_accessed_at' => $progress->get_last_accessed_at()?->format('Y-m-d H:i:s'),
		];
	}

	/**
	 * Map an EnrollmentLessonProgress entity to database array for update.
	 *
	 * @param EnrollmentLessonProgress $progress Progress entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(EnrollmentLessonProgress $progress): array
	{
		return [
			'is_completed' => $progress->is_completed() ? 1 : 0,
			'completed_at' => $progress->get_completed_at()?->format('Y-m-d H:i:s'),
			'watched_seconds' => $progress->get_watched_seconds(),
			'last_accessed_at' => $progress->get_last_accessed_at()?->format('Y-m-d H:i:s'),
		];
	}
}
