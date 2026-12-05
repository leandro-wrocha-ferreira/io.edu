<?php

namespace tests\unit\usecases\enrollment;

use app\domain\course\constants\ContentStatus;
use app\domain\course\Course;
use app\domain\course\CourseLesson;
use app\domain\course\CourseModule;
use app\domain\course\value_objects\CourseStatus;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\usecases\enrollment\SaveStudentLessonNoteUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentLessonNoteRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for SaveStudentLessonNoteUseCase.
 */
class SaveStudentLessonNoteUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockCourseModuleRepository $module_repository;
	private MockCourseLessonRepository $lesson_repository;
	private MockEnrollmentLessonNoteRepository $note_repository;
	private SaveStudentLessonNoteUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->module_repository = new MockCourseModuleRepository();
		$this->lesson_repository = new MockCourseLessonRepository();
		$this->note_repository = new MockEnrollmentLessonNoteRepository();

		$this->use_case = new SaveStudentLessonNoteUseCase(
			$this->enrollment_repository,
			$this->course_repository,
			$this->module_repository,
			$this->lesson_repository,
			$this->note_repository
		);
	}

	/**
	 * Test creating and updating a student's note for a published lesson.
	 *
	 * @return void
	 */
	public function test_creates_and_updates_student_note(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso Notas', status: CourseStatus::ACTIVE));
		$enrollment = Enrollment::create(10, (int) $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate();
		$this->enrollment_repository->save($enrollment);

		$module = $this->module_repository->save(CourseModule::create((int) $course->get_id(), 'Módulo 1', null, 1, ContentStatus::PUBLISHED));
		$lesson = $this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Aula 1', null, 1, ContentStatus::PUBLISHED));

		$created_note = $this->use_case->execute(10, (int) $course->get_id(), (int) $lesson->get_id(), 'Primeira anotação');
		$this->assertNotNull($created_note->get_id());
		$this->assertSame('Primeira anotação', $created_note->get_content());

		$updated_note = $this->use_case->execute(10, (int) $course->get_id(), (int) $lesson->get_id(), 'Anotação revisada');
		$this->assertSame($created_note->get_id(), $updated_note->get_id());
		$this->assertSame('Anotação revisada', $updated_note->get_content());
	}

	/**
	 * Test saving note for draft lesson throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_throws_not_found_for_draft_lesson(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso Notas', status: CourseStatus::ACTIVE));
		$enrollment = Enrollment::create(10, (int) $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate();
		$this->enrollment_repository->save($enrollment);

		$module = $this->module_repository->save(CourseModule::create((int) $course->get_id(), 'Módulo 1', null, 1, ContentStatus::PUBLISHED));
		$draft_lesson = $this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Rascunho', null, 1, ContentStatus::DRAFT));

		$this->expectException(NotFoundException::class);
		$this->use_case->execute(10, (int) $course->get_id(), (int) $draft_lesson->get_id(), 'Texto');
	}

	/**
	 * Test saving note without active enrollment throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_without_active_enrollment(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso', status: CourseStatus::ACTIVE));

		$this->expectException(ForbiddenException::class);
		$this->use_case->execute(10, (int) $course->get_id(), 1, 'Texto');
	}
}
