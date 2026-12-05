<?php

namespace app\usecases\certificate;

use app\domain\course\repositories\CourseLessonRepositoryInterface;
use app\domain\course\repositories\CourseModuleRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentLessonProgressRepositoryInterface;
use DateTime;

/**
 * Shared application helper calculating published course completion progress for an enrollment.
 */
final class CourseCompletionCalculator
{
	/**
	 * Calculate published lesson completion metrics and latest completion timestamp.
	 *
	 * @param int $course_id Course ID
	 * @param int $enrollment_id Enrollment ID
	 * @param CourseModuleRepositoryInterface $module_repository Module repository
	 * @param CourseLessonRepositoryInterface $lesson_repository Lesson repository
	 * @param EnrollmentLessonProgressRepositoryInterface $progress_repository Progress repository
	 * @return array{
	 *     total_lessons: int,
	 *     completed_lessons: int,
	 *     is_completed: bool,
	 *     completed_at: DateTime|null
	 * }
	 */
	public static function calculate(
		int $course_id,
		int $enrollment_id,
		CourseModuleRepositoryInterface $module_repository,
		CourseLessonRepositoryInterface $lesson_repository,
		EnrollmentLessonProgressRepositoryInterface $progress_repository
	): array
	{
		$modules = $module_repository->find_by_course_id($course_id, true);
		$published_lesson_ids = [];

		foreach ($modules as $module) {
			$module_id = $module->get_id();
			if ($module_id === null) {
				continue;
			}

			$lessons = $lesson_repository->find_by_module_id($module_id, true);
			foreach ($lessons as $lesson) {
				$lesson_id = $lesson->get_id();
				if ($lesson_id !== null) {
					$published_lesson_ids[$lesson_id] = true;
				}
			}
		}

		$total_lessons = count($published_lesson_ids);
		if ($total_lessons === 0) {
			return [
				'total_lessons' => 0,
				'completed_lessons' => 0,
				'is_completed' => false,
				'completed_at' => null,
			];
		}

		$progress_records = $progress_repository->find_by_enrollment_id($enrollment_id);
		$completed_map = [];
		$latest_completed_at = null;

		foreach ($progress_records as $record) {
			$lesson_id = $record->get_lesson_id();
			if (!$record->is_completed() || !isset($published_lesson_ids[$lesson_id])) {
				continue;
			}

			$completed_map[$lesson_id] = true;
			$record_completed_at = $record->get_completed_at();
			if ($record_completed_at !== null && ($latest_completed_at === null || $record_completed_at > $latest_completed_at)) {
				$latest_completed_at = $record_completed_at;
			}
		}

		$completed_lessons = count($completed_map);

		return [
			'total_lessons' => $total_lessons,
			'completed_lessons' => $completed_lessons,
			'is_completed' => $completed_lessons >= $total_lessons,
			'completed_at' => $latest_completed_at,
		];
	}
}
