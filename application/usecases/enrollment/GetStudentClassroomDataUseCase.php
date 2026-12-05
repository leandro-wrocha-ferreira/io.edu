<?php

namespace app\usecases\enrollment;

use app\domain\course\blocks\AttachmentBlock;
use app\domain\course\blocks\QuizBlock;
use app\domain\course\blocks\TextBlock;
use app\domain\course\blocks\VideoBlock;
use app\domain\course\Course;
use app\domain\course\CourseLesson;
use app\domain\course\CourseModule;
use app\domain\course\repositories\CourseLessonRepositoryInterface;
use app\domain\course\repositories\CourseModuleRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course\repositories\LessonBlockRepositoryInterface;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\EnrollmentLessonNote;
use app\domain\enrollment\EnrollmentLessonProgress;
use app\domain\enrollment\repositories\EnrollmentLessonNoteRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentLessonProgressRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;

/**
 * Use case for assembling all data required to render the student's virtual classroom.
 */
class GetStudentClassroomDataUseCase
{
	private EnrollmentRepositoryInterface $enrollment_repository;
	private CourseRepositoryInterface $course_repository;
	private CourseModuleRepositoryInterface $module_repository;
	private CourseLessonRepositoryInterface $lesson_repository;
	private LessonBlockRepositoryInterface $block_repository;
	private EnrollmentLessonProgressRepositoryInterface $progress_repository;
	private EnrollmentLessonNoteRepositoryInterface $note_repository;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 * @param CourseRepositoryInterface $course_repository Course repository
	 * @param CourseModuleRepositoryInterface $module_repository Course module repository
	 * @param CourseLessonRepositoryInterface $lesson_repository Course lesson repository
	 * @param LessonBlockRepositoryInterface $block_repository Lesson block repository
	 * @param EnrollmentLessonProgressRepositoryInterface $progress_repository Lesson progress repository
	 * @param EnrollmentLessonNoteRepositoryInterface $note_repository Lesson note repository
	 */
	public function __construct(
		EnrollmentRepositoryInterface $enrollment_repository,
		CourseRepositoryInterface $course_repository,
		CourseModuleRepositoryInterface $module_repository,
		CourseLessonRepositoryInterface $lesson_repository,
		LessonBlockRepositoryInterface $block_repository,
		EnrollmentLessonProgressRepositoryInterface $progress_repository,
		EnrollmentLessonNoteRepositoryInterface $note_repository
	)
	{
		$this->enrollment_repository = $enrollment_repository;
		$this->course_repository = $course_repository;
		$this->module_repository = $module_repository;
		$this->lesson_repository = $lesson_repository;
		$this->block_repository = $block_repository;
		$this->progress_repository = $progress_repository;
		$this->note_repository = $note_repository;
	}

	/**
	 * Load course curriculum, active lesson, progress, and personal note for an enrolled student.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param int|null $requested_lesson_id Optional specific lesson ID requested
	 * @return array{
	 *     course: Course,
	 *     enrollment: Enrollment,
	 *     modules: array<CourseModule>,
	 *     active_module: CourseModule|null,
	 *     active_module_number: int,
	 *     active_lesson: CourseLesson|null,
	 *     active_lesson_number: int,
	 *     previous_lesson: CourseLesson|null,
	 *     next_lesson: CourseLesson|null,
	 *     active_lesson_progress: EnrollmentLessonProgress|null,
	 *     active_lesson_note: EnrollmentLessonNote|null,
	 *     video_blocks: array<VideoBlock>,
	 *     text_blocks: array<TextBlock>,
	 *     attachment_blocks: array<AttachmentBlock>,
	 *     quiz_blocks: array<QuizBlock>,
	 *     completed_lesson_ids: array<int, bool>,
	 *     module_stats: array<int, array{total_lessons: int, completed_lessons: int, percentage: int, is_active_module: bool}>,
	 *     progress: array{total_lessons: int, completed_lessons: int, progress_percentage: int}
	 * }
	 * @throws NotFoundException When course or requested lesson does not exist
	 * @throws ForbiddenException When student does not have an active enrollment
	 */
	public function execute(int $user_id, int $course_id, ?int $requested_lesson_id = null): array
	{
		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null) {
			throw new NotFoundException("Course not found");
		}

		$enrollment = $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id);
		if ($enrollment === null || !$enrollment->is_currently_active()) {
			throw new ForbiddenException("You do not have an active enrollment for this course");
		}

		$enrollment_id = (int) $enrollment->get_id();
		$progress_records = $this->progress_repository->find_by_enrollment_id($enrollment_id);

		$progress_by_lesson_id = [];
		$completed_lesson_ids = [];
		foreach ($progress_records as $record) {
			$progress_by_lesson_id[$record->get_lesson_id()] = $record;
			if ($record->is_completed()) {
				$completed_lesson_ids[$record->get_lesson_id()] = true;
			}
		}

		$modules = $this->module_repository->find_by_course_id($course_id, true);
		$flat_entries = [];
		$lesson_sequence = 0;

		foreach ($modules as $module_index => $module) {
			$module_id = $module->get_id();
			if ($module_id === null) {
				continue;
			}

			$lessons = $this->lesson_repository->find_by_module_id($module_id, true);
			foreach ($lessons as $lesson) {
				$lesson_id = $lesson->get_id();
				if ($lesson_id !== null) {
					$blocks = $this->block_repository->find_by_lesson_id($lesson_id);
					$lesson->set_blocks($blocks);
					$lesson_sequence++;
					$flat_entries[] = [
						'module' => $module,
						'module_number' => $module_index + 1,
						'lesson' => $lesson,
						'lesson_number' => $lesson_sequence,
					];
				}
			}

			$module->set_lessons($lessons);
		}

		$active_entry_index = $this->resolve_active_entry_index(
			$flat_entries,
			$completed_lesson_ids,
			$requested_lesson_id
		);

		$active_module = null;
		$active_module_number = 0;
		$active_lesson = null;
		$active_lesson_number = 0;
		$previous_lesson = null;
		$next_lesson = null;
		$active_lesson_progress = null;
		$active_lesson_note = null;
		$video_blocks = [];
		$text_blocks = [];
		$attachment_blocks = [];
		$quiz_blocks = [];

		if ($active_entry_index !== null) {
			$active_entry = $flat_entries[$active_entry_index];
			$active_module = $active_entry['module'];
			$active_module_number = $active_entry['module_number'];
			$active_lesson = $active_entry['lesson'];
			$active_lesson_number = $active_entry['lesson_number'];

			if ($active_entry_index > 0) {
				$previous_lesson = $flat_entries[$active_entry_index - 1]['lesson'];
			}
			if ($active_entry_index < count($flat_entries) - 1) {
				$next_lesson = $flat_entries[$active_entry_index + 1]['lesson'];
			}

			$active_lesson_id = (int) $active_lesson->get_id();
			$active_lesson_progress = $progress_by_lesson_id[$active_lesson_id] ?? null;
			$active_lesson_note = $this->note_repository->find_by_enrollment_and_lesson(
				$enrollment_id,
				$active_lesson_id
			);

			foreach ($active_lesson->get_blocks() as $block) {
				if ($block instanceof VideoBlock) {
					$video_blocks[] = $block;
				} elseif ($block instanceof TextBlock) {
					$text_blocks[] = $block;
				} elseif ($block instanceof AttachmentBlock) {
					$attachment_blocks[] = $block;
				} elseif ($block instanceof QuizBlock) {
					$quiz_blocks[] = $block;
				}
			}
		}

		$total_lessons = count($flat_entries);
		$completed_lessons = 0;
		$module_stats = [];
		$active_module_id = $active_module?->get_id();

		foreach ($modules as $module) {
			$module_id = $module->get_id();
			if ($module_id === null) {
				continue;
			}

			$module_lessons = $module->get_lessons();
			$module_total = count($module_lessons);
			$module_completed = 0;

			foreach ($module_lessons as $lesson) {
				$lesson_id = (int) $lesson->get_id();
				if (isset($completed_lesson_ids[$lesson_id])) {
					$module_completed++;
					$completed_lessons++;
				}
			}

			$module_percentage = $module_total > 0
				? (int) round(($module_completed / $module_total) * 100)
				: 0;

			$module_stats[$module_id] = [
				'total_lessons' => $module_total,
				'completed_lessons' => $module_completed,
				'percentage' => $module_percentage,
				'is_active_module' => $active_module_id !== null && $module_id === $active_module_id,
			];
		}

		$progress_percentage = $total_lessons > 0
			? (int) round(($completed_lessons / $total_lessons) * 100)
			: 0;

		return [
			'course' => $course,
			'enrollment' => $enrollment,
			'modules' => $modules,
			'active_module' => $active_module,
			'active_module_number' => $active_module_number,
			'active_lesson' => $active_lesson,
			'active_lesson_number' => $active_lesson_number,
			'previous_lesson' => $previous_lesson,
			'next_lesson' => $next_lesson,
			'active_lesson_progress' => $active_lesson_progress,
			'active_lesson_note' => $active_lesson_note,
			'video_blocks' => $video_blocks,
			'text_blocks' => $text_blocks,
			'attachment_blocks' => $attachment_blocks,
			'quiz_blocks' => $quiz_blocks,
			'completed_lesson_ids' => $completed_lesson_ids,
			'module_stats' => $module_stats,
			'progress' => [
				'total_lessons' => $total_lessons,
				'completed_lessons' => $completed_lessons,
				'progress_percentage' => $progress_percentage,
			],
		];
	}

	/**
	 * Determine which flattened lesson entry should be active.
	 *
	 * @param array<int, array{module: CourseModule, module_number: int, lesson: CourseLesson, lesson_number: int}> $flat_entries Ordered published lessons
	 * @param array<int, bool> $completed_lesson_ids Map of completed lesson IDs
	 * @param int|null $requested_lesson_id Optional explicitly requested lesson ID
	 * @return int|null Index into $flat_entries, or null if curriculum is empty
	 * @throws NotFoundException When a requested lesson ID does not exist in the course curriculum
	 */
	private function resolve_active_entry_index(
		array $flat_entries,
		array $completed_lesson_ids,
		?int $requested_lesson_id
	): ?int
	{
		if (empty($flat_entries)) {
			if ($requested_lesson_id !== null && $requested_lesson_id > 0) {
				throw new NotFoundException("Lesson not found in this course");
			}
			return null;
		}

		if ($requested_lesson_id !== null && $requested_lesson_id > 0) {
			foreach ($flat_entries as $entry_index => $entry) {
				if ((int) $entry['lesson']->get_id() === $requested_lesson_id) {
					return $entry_index;
				}
			}
			throw new NotFoundException("Lesson not found in this course");
		}

		foreach ($flat_entries as $entry_index => $entry) {
			$lesson_id = (int) $entry['lesson']->get_id();
			if (!isset($completed_lesson_ids[$lesson_id])) {
				return $entry_index;
			}
		}

		return 0;
	}
}
