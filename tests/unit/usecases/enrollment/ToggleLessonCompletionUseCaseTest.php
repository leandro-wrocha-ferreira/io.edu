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
use app\usecases\enrollment\ToggleLessonCompletionUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentLessonProgressRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for ToggleLessonCompletionUseCase.
 */
class ToggleLessonCompletionUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockCourseModuleRepository $module_repository;
	private MockCourseLessonRepository $lesson_repository;
	private MockEnrollmentLessonProgressRepository $progress_repository;
	private ToggleLessonCompletionUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->module_repository = new MockCourseModuleRepository();
		$this->lesson_repository = new MockCourseLessonRepository();
		$this->progress_repository = new MockEnrollmentLessonProgressRepository();

		$this->use_case = new ToggleLessonCompletionUseCase(
			$this->enrollment_repository,
			$this->course_repository,
			$this->module_repository,
			$this->lesson_repository,
			$this->progress_repository
		);
	}

	/**
	 * Test toggling lesson completion updates progress percentage both ways.
	 *
	 * @return void
	 */
	public function test_toggles_lesson_completion_and_recalculates_progress(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso Progresso', status: CourseStatus::ACTIVE));
		$enrollment = Enrollment::create(10, (int) $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate();
		$this->enrollment_repository->save($enrollment);

		$module = $this->module_repository->save(CourseModule::create((int) $course->get_id(), 'Módulo 1', null, 1, ContentStatus::PUBLISHED));
		$lesson_one = $this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Aula 1', null, 1, ContentStatus::PUBLISHED));
		$this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Aula 2', null, 2, ContentStatus::PUBLISHED));

		$completed_result = $this->use_case->execute(10, (int) $course->get_id(), (int) $lesson_one->get_id(), true);
		$this->assertTrue($completed_result['is_completed']);
		$this->assertSame(1, $completed_result['completed_lessons']);
		$this->assertSame(2, $completed_result['total_lessons']);
		$this->assertSame(50, $completed_result['progress_percentage']);
		$this->assertSame(50, $completed_result['module_percentage']);

		$incomplete_result = $this->use_case->execute(10, (int) $course->get_id(), (int) $lesson_one->get_id(), false);
		$this->assertFalse($incomplete_result['is_completed']);
		$this->assertSame(0, $incomplete_result['completed_lessons']);
		$this->assertSame(0, $incomplete_result['progress_percentage']);
	}

	/**
	 * Test toggling completion on a lesson outside the course throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_throws_not_found_when_lesson_not_in_course(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso', status: CourseStatus::ACTIVE));
		$enrollment = Enrollment::create(10, (int) $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate();
		$this->enrollment_repository->save($enrollment);

		$this->expectException(NotFoundException::class);
		$this->use_case->execute(10, (int) $course->get_id(), 999);
	}

	/**
	 * Test toggling completion without active enrollment throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_without_active_enrollment(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso', status: CourseStatus::ACTIVE));

		$this->expectException(ForbiddenException::class);
		$this->use_case->execute(10, (int) $course->get_id(), 1);
	}
}
