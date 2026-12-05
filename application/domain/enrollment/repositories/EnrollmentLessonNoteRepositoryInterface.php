<?php

namespace app\domain\enrollment\repositories;

use app\domain\enrollment\EnrollmentLessonNote;

/**
 * Repository interface for student lesson notes persistence.
 */
interface EnrollmentLessonNoteRepositoryInterface
{
	/**
	 * Find a note by enrollment and lesson.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @param int $lesson_id Lesson ID
	 * @return EnrollmentLessonNote|null
	 */
	public function find_by_enrollment_and_lesson(int $enrollment_id, int $lesson_id): ?EnrollmentLessonNote;

	/**
	 * Save (insert or update) a lesson note.
	 *
	 * @param EnrollmentLessonNote $note Note entity
	 * @return EnrollmentLessonNote
	 */
	public function save(EnrollmentLessonNote $note): EnrollmentLessonNote;
}
