<?php

namespace app\domain\enrollment\repositories;

use app\domain\enrollment\EnrollmentLessonProgress;

/**
 * Repository interface for student lesson progress persistence.
 */
interface EnrollmentLessonProgressRepositoryInterface
{
	/**
	 * Find all progress records for an enrollment.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @return array<EnrollmentLessonProgress>
	 */
	public function find_by_enrollment_id(int $enrollment_id): array;

	/**
	 * Find a specific progress record by enrollment and lesson.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @param int $lesson_id Lesson ID
	 * @return EnrollmentLessonProgress|null
	 */
	public function find_by_enrollment_and_lesson(int $enrollment_id, int $lesson_id): ?EnrollmentLessonProgress;

	/**
	 * Save (insert or update) a progress record.
	 *
	 * @param EnrollmentLessonProgress $progress Progress entity
	 * @return EnrollmentLessonProgress
	 */
	public function save(EnrollmentLessonProgress $progress): EnrollmentLessonProgress;
}
