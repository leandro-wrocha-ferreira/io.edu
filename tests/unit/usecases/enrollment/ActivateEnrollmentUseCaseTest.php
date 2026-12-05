<?php

namespace tests\unit\usecases\enrollment;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\NotFoundException;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for ActivateEnrollmentUseCase.
 */
class ActivateEnrollmentUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private ActivateEnrollmentUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->use_case = new ActivateEnrollmentUseCase($this->enrollment_repository, $this->course_repository);
	}

	/**
	 * Test activating a limited-time course calculates expiration date.
	 *
	 * @return void
	 */
	public function test_activates_limited_time_enrollment_with_calculated_expiration(): void
	{
		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso 30 dias',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIMITED_TIME, 30),
			workload: new Workload(10)
		));

		$enrollment = $this->enrollment_repository->save(Enrollment::create(
			5,
			$course->get_id(),
			EnrollmentOrigin::one_time(),
			EnrollmentStatus::pending_payment(),
			null,
			10
		));

		$activated = $this->use_case->execute($enrollment->get_id());

		$this->assertTrue($activated->is_currently_active());
		$this->assertNotNull($activated->get_expires_at());
	}

	/**
	 * Test activating subscription enrollment uses cycle end date.
	 *
	 * @return void
	 */
	public function test_activates_subscription_enrollment_with_cycle_end_date(): void
	{
		$enrollment = $this->enrollment_repository->save(Enrollment::create(
			5,
			99,
			EnrollmentOrigin::subscription(),
			EnrollmentStatus::pending_payment(),
			null,
			11,
			22
		));

		$cycle_end = new DateTime('+1 month');
		$activated = $this->use_case->execute($enrollment->get_id(), $cycle_end);

		$this->assertTrue($activated->is_currently_active());
		$this->assertSame($cycle_end->format('Y-m-d'), $activated->get_expires_at()->format('Y-m-d'));
	}

	/**
	 * Test missing enrollment throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_throws_not_found_for_unknown_enrollment(): void
	{
		$this->expectException(NotFoundException::class);
		$this->use_case->execute(999);
	}
}
