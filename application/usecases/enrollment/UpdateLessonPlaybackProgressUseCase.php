<?php

namespace app\usecases\enrollment;

use app\domain\course\repositories\CourseLessonRepositoryInterface;
use app\domain\course\repositories\CourseModuleRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\EnrollmentLessonProgress;
use app\domain\enrollment\repositories\EnrollmentLessonProgressRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;

/**
 * Use case for recording student video playback progress and auto-completing lessons at the course threshold.
 */
class UpdateLessonPlaybackProgressUseCase
{
	private EnrollmentRepositoryInterface $enrollment_repository;
	private CourseRepositoryInterface $course_repository;
	private CourseModuleRepositoryInterface $module_repository;
	private CourseLessonRepositoryInterface $lesson_repository;
	private EnrollmentLessonProgressRepositoryInterface $progress_repository;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 * @param CourseRepositoryInterface $course_repository Course repository
	 * @param CourseModuleRepositoryInterface $module_repository Course module repository
	 * @param CourseLessonRepositoryInterface $lesson_repository Course lesson repository
	 * @param EnrollmentLessonProgressRepositoryInterface $progress_repository Lesson progress repository
	 */
	public function __construct(
		EnrollmentRepositoryInterface $enrollment_repository,
		CourseRepositoryInterface $course_repository,
		CourseModuleRepositoryInterface $module_repository,
		CourseLessonRepositoryInterface $lesson_repository,
		EnrollmentLessonProgressRepositoryInterface $progress_repository
	)
	{
		$this->enrollment_repository = $enrollment_repository;
		$this->course_repository = $course_repository;
		$this->module_repository = $module_repository;
		$this->lesson_repository = $lesson_repository;
		$this->progress_repository = $progress_repository;
	}

	/**
	 * Update watched seconds for a lesson and automatically mark completed if threshold is reached.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param int $lesson_id Lesson ID
	 * @param int $watched_seconds Current playback timestamp in seconds
	 * @param int $duration_seconds Total video duration in seconds
	 * @return array{
	 *     lesson_id: int,
	 *     module_id: int,
	 *     watched_seconds: int,
	 *     is_completed: bool,
	 *     auto_completed: bool,
	 *     completed_lessons: int,
	 *     total_lessons: int,
	 *     progress_percentage: int,
	 *     module_completed_lessons: int,
	 *     module_total_lessons: int,
	 *     module_percentage: int
	 * }
	 * @throws NotFoundException When course or lesson is not found
	 * @throws ForbiddenException When student does not have an active enrollment
	 */
	public function execute(
		int $user_id,
		int $course_id,
		int $lesson_id,
		int $watched_seconds,
		int $duration_seconds = 0
	): array
	{
		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null) {
			throw new NotFoundException("Course not found");
		}

		$enrollment = $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id);
		if ($enrollment === null || !$enrollment->is_currently_active()) {
			throw new ForbiddenException("You do not have an active enrollment for this course");
		}

		$modules = $this->module_repository->find_by_course_id($course_id, true);
		$target_module_id = null;
		$published_lesson_ids = [];
		$lessons_by_module = [];

		foreach ($modules as $module) {
			$module_id = $module->get_id();
			if ($module_id === null) {
				continue;
			}

			$lessons = $this->lesson_repository->find_by_module_id($module_id, true);
			$lessons_by_module[$module_id] = [];

			foreach ($lessons as $lesson) {
				$current_lesson_id = $lesson->get_id();
				if ($current_lesson_id === null) {
					continue;
				}
				$published_lesson_ids[$current_lesson_id] = true;
				$lessons_by_module[$module_id][] = $current_lesson_id;

				if ($current_lesson_id === $lesson_id) {
					$target_module_id = $module_id;
				}
			}
		}

		if ($target_module_id === null) {
			throw new NotFoundException("Lesson not found in this course");
		}

		$enrollment_id = (int) $enrollment->get_id();
		$progress = $this->progress_repository->find_by_enrollment_and_lesson($enrollment_id, $lesson_id);

		if ($progress === null) {
			$progress = EnrollmentLessonProgress::create($enrollment_id, $lesson_id);
		}

		$safe_watched = max(0, $watched_seconds);
		$progress->update_watched_seconds($safe_watched);

		$was_completed = $progress->is_completed();
		$min_percentage = $course->get_video_min_completion_percentage();
		if (!$was_completed && $duration_seconds > 0) {
			$watched_percentage = ($safe_watched / $duration_seconds) * 100;
			if ($watched_percentage >= $min_percentage) {
				$progress->mark_completed();
			}
		}

		$saved_progress = $this->progress_repository->save($progress);
		$auto_completed = !$was_completed && $saved_progress->is_completed();

		$all_progress = $this->progress_repository->find_by_enrollment_id($enrollment_id);
		$completed_map = [];
		foreach ($all_progress as $record) {
			if ($record->is_completed() && isset($published_lesson_ids[$record->get_lesson_id()])) {
				$completed_map[$record->get_lesson_id()] = true;
			}
		}

		$total_lessons = count($published_lesson_ids);
		$completed_lessons = count($completed_map);
		$progress_percentage = $total_lessons > 0
			? (int) round(($completed_lessons / $total_lessons) * 100)
			: 0;

		$module_lesson_ids = $lessons_by_module[$target_module_id] ?? [];
		$module_total_lessons = count($module_lesson_ids);
		$module_completed_lessons = 0;
		foreach ($module_lesson_ids as $module_lesson_id) {
			if (isset($completed_map[$module_lesson_id])) {
				$module_completed_lessons++;
			}
		}
		$module_percentage = $module_total_lessons > 0
			? (int) round(($module_completed_lessons / $module_total_lessons) * 100)
			: 0;

		return [
			'lesson_id' => $lesson_id,
			'module_id' => $target_module_id,
			'watched_seconds' => $saved_progress->get_watched_seconds(),
			'is_completed' => $saved_progress->is_completed(),
			'auto_completed' => $auto_completed,
			'completed_lessons' => $completed_lessons,
			'total_lessons' => $total_lessons,
			'progress_percentage' => $progress_percentage,
			'module_completed_lessons' => $module_completed_lessons,
			'module_total_lessons' => $module_total_lessons,
			'module_percentage' => $module_percentage,
		];
	}
}
