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
use app\usecases\enrollment\UpdateLessonPlaybackProgressUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentLessonProgressRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for UpdateLessonPlaybackProgressUseCase.
 */
class UpdateLessonPlaybackProgressUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockCourseModuleRepository $module_repository;
	private MockCourseLessonRepository $lesson_repository;
	private MockEnrollmentLessonProgressRepository $progress_repository;
	private UpdateLessonPlaybackProgressUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->module_repository = new MockCourseModuleRepository();
		$this->lesson_repository = new MockCourseLessonRepository();
		$this->progress_repository = new MockEnrollmentLessonProgressRepository();

		$this->use_case = new UpdateLessonPlaybackProgressUseCase(
			$this->enrollment_repository,
			$this->course_repository,
			$this->module_repository,
			$this->lesson_repository,
			$this->progress_repository
		);
	}

	/**
	 * Test playback progress saves watched seconds and auto-completes at course threshold.
	 *
	 * @return void
	 */
	public function test_saves_watched_seconds_and_auto_completes_at_threshold(): void
	{
		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Vídeo',
			status: CourseStatus::ACTIVE,
			video_min_completion_percentage: 80
		));
		$enrollment = Enrollment::create(10, (int) $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate();
		$this->enrollment_repository->save($enrollment);

		$module = $this->module_repository->save(CourseModule::create((int) $course->get_id(), 'Módulo 1', null, 1, ContentStatus::PUBLISHED));
		$lesson = $this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Aula 1', null, 1, ContentStatus::PUBLISHED));

		$partial = $this->use_case->execute(10, (int) $course->get_id(), (int) $lesson->get_id(), 50, 100);
		$this->assertSame(50, $partial['watched_seconds']);
		$this->assertFalse($partial['is_completed']);
		$this->assertFalse($partial['auto_completed']);

		$completed = $this->use_case->execute(10, (int) $course->get_id(), (int) $lesson->get_id(), 85, 100);
		$this->assertSame(85, $completed['watched_seconds']);
		$this->assertTrue($completed['is_completed']);
		$this->assertTrue($completed['auto_completed']);
		$this->assertSame(100, $completed['progress_percentage']);
	}

	/**
	 * Test invalid lesson throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_throws_not_found_for_invalid_lesson(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso', status: CourseStatus::ACTIVE));
		$enrollment = Enrollment::create(10, (int) $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate();
		$this->enrollment_repository->save($enrollment);

		$this->expectException(NotFoundException::class);
		$this->use_case->execute(10, (int) $course->get_id(), 999, 10, 100);
	}

	/**
	 * Test missing active enrollment throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_without_active_enrollment(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso', status: CourseStatus::ACTIVE));

		$this->expectException(ForbiddenException::class);
		$this->use_case->execute(10, (int) $course->get_id(), 1, 10, 100);
	}
}
