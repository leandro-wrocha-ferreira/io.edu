<?php

namespace app\models\mappers;

use app\domain\enrollment\EnrollmentLessonNote;
use app\models\dtos\EnrollmentLessonNoteDatabase;

/**
 * Mapper for converting between EnrollmentLessonNoteDatabase DTOs and entities.
 */
class EnrollmentLessonNoteMapper
{
	/**
	 * Convert a database DTO into an EnrollmentLessonNote domain entity.
	 *
	 * @param EnrollmentLessonNoteDatabase $row Raw database DTO
	 * @return EnrollmentLessonNote
	 */
	public static function to_entity(EnrollmentLessonNoteDatabase $row): EnrollmentLessonNote
	{
		return EnrollmentLessonNote::create(
			$row->enrollment_id,
			$row->lesson_id,
			$row->content,
			$row->id,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Map an EnrollmentLessonNote entity to database array for insert.
	 *
	 * @param EnrollmentLessonNote $note Note entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(EnrollmentLessonNote $note): array
	{
		return [
			'enrollment_id' => $note->get_enrollment_id(),
			'lesson_id' => $note->get_lesson_id(),
			'content' => $note->get_content(),
		];
	}

	/**
	 * Map an EnrollmentLessonNote entity to database array for update.
	 *
	 * @param EnrollmentLessonNote $note Note entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(EnrollmentLessonNote $note): array
	{
		return [
			'content' => $note->get_content(),
		];
	}
}
