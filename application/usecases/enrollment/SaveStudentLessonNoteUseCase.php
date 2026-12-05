<?php

namespace app\usecases\enrollment;

use app\domain\course\repositories\CourseLessonRepositoryInterface;
use app\domain\course\repositories\CourseModuleRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\EnrollmentLessonNote;
use app\domain\enrollment\repositories\EnrollmentLessonNoteRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;

/**
 * Use case for saving a student's personal notes on a lesson.
 */
class SaveStudentLessonNoteUseCase
{
	private EnrollmentRepositoryInterface $enrollment_repository;
	private CourseRepositoryInterface $course_repository;
	private CourseModuleRepositoryInterface $module_repository;
	private CourseLessonRepositoryInterface $lesson_repository;
	private EnrollmentLessonNoteRepositoryInterface $note_repository;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 * @param CourseRepositoryInterface $course_repository Course repository
	 * @param CourseModuleRepositoryInterface $module_repository Course module repository
	 * @param CourseLessonRepositoryInterface $lesson_repository Course lesson repository
	 * @param EnrollmentLessonNoteRepositoryInterface $note_repository Lesson note repository
	 */
	public function __construct(
		EnrollmentRepositoryInterface $enrollment_repository,
		CourseRepositoryInterface $course_repository,
		CourseModuleRepositoryInterface $module_repository,
		CourseLessonRepositoryInterface $lesson_repository,
		EnrollmentLessonNoteRepositoryInterface $note_repository
	)
	{
		$this->enrollment_repository = $enrollment_repository;
		$this->course_repository = $course_repository;
		$this->module_repository = $module_repository;
		$this->lesson_repository = $lesson_repository;
		$this->note_repository = $note_repository;
	}

	/**
	 * Create or update the student's note for a published lesson in their enrolled course.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param int $lesson_id Lesson ID
	 * @param string $content Note content
	 * @return EnrollmentLessonNote
	 * @throws NotFoundException When course or lesson is not found
	 * @throws ForbiddenException When student does not have an active enrollment
	 */
	public function execute(int $user_id, int $course_id, int $lesson_id, string $content): EnrollmentLessonNote
	{
		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null) {
			throw new NotFoundException("Course not found");
		}

		$enrollment = $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id);
		if ($enrollment === null || !$enrollment->is_currently_active()) {
			throw new ForbiddenException("You do not have an active enrollment for this course");
		}

		$lesson = $this->lesson_repository->find_by_id($lesson_id);
		if ($lesson === null || !$lesson->is_published()) {
			throw new NotFoundException("Lesson not found in this course");
		}

		$module = $this->module_repository->find_by_id($lesson->get_module_id());
		if ($module === null || $module->get_course_id() !== $course_id || !$module->is_published()) {
			throw new NotFoundException("Lesson not found in this course");
		}

		$enrollment_id = (int) $enrollment->get_id();
		$note = $this->note_repository->find_by_enrollment_and_lesson($enrollment_id, $lesson_id);

		if ($note === null) {
			$note = EnrollmentLessonNote::create($enrollment_id, $lesson_id, $content);
		} else {
			$note->update_content($content);
		}

		return $this->note_repository->save($note);
	}
}
