<?php

namespace tests\unit\usecases\enrollment;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseStatus;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ForbiddenException;
use app\usecases\enrollment\VerifyStudentCourseAccessUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for VerifyStudentCourseAccessUseCase.
 */
class VerifyStudentCourseAccessUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private VerifyStudentCourseAccessUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->use_case = new VerifyStudentCourseAccessUseCase($this->enrollment_repository, $this->course_repository);
	}

	/**
	 * Test active enrollment grants access.
	 *
	 * @return void
	 */
	public function test_active_enrollment_grants_access(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso Acesso', status: CourseStatus::ACTIVE));
		$enrollment = Enrollment::create(10, $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate(new DateTime('+10 days'));
		$this->enrollment_repository->save($enrollment);

		$result = $this->use_case->execute(10, $course->get_id());
		$this->assertTrue($result->is_currently_active());
	}

	/**
	 * Test pending enrollment is forbidden from classroom.
	 *
	 * @return void
	 */
	public function test_pending_enrollment_is_forbidden(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso Bloqueado', status: CourseStatus::ACTIVE));
		$this->enrollment_repository->save(Enrollment::create(10, $course->get_id(), EnrollmentOrigin::one_time(), EnrollmentStatus::pending_payment(), null, 77));

		$this->expectException(ForbiddenException::class);
		$this->use_case->execute(10, $course->get_id());
	}
}
