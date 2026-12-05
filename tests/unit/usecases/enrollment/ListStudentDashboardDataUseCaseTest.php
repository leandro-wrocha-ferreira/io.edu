<?php

namespace tests\unit\usecases\enrollment;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\EnrollmentCurriculumSnapshot;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\usecases\enrollment\ListStudentDashboardDataUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentCurriculumSnapshotRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for ListStudentDashboardDataUseCase.
 */
class ListStudentDashboardDataUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockEnrollmentCurriculumSnapshotRepository $snapshot_repository;
	private MockCourseRepository $course_repository;
	private ListStudentDashboardDataUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->snapshot_repository = new MockEnrollmentCurriculumSnapshotRepository();
		$this->course_repository = new MockCourseRepository();
		$this->use_case = new ListStudentDashboardDataUseCase(
			$this->enrollment_repository,
			$this->snapshot_repository,
			$this->course_repository
		);
	}

	/**
	 * Test separating active and pending enrollments with real workload hours.
	 *
	 * @return void
	 */
	public function test_returns_active_and_pending_enrollments_with_metrics(): void
	{
		$course_active = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Ativo',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(40)
		));
		$course_pending = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Pendente',
			status: CourseStatus::ACTIVE
		));

		$enrollment_active = Enrollment::create(10, $course_active->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment_active->activate();
		$saved_active = $this->enrollment_repository->save($enrollment_active);
		$this->snapshot_repository->save(EnrollmentCurriculumSnapshot::create($saved_active->get_id(), $course_active->get_id(), null, ['modules' => []]));

		$this->enrollment_repository->save(Enrollment::create(10, $course_pending->get_id(), EnrollmentOrigin::one_time(), EnrollmentStatus::pending_payment(), null, 50));

		$result = $this->use_case->execute(10);

		$this->assertSame(1, $result['metrics']['active_count']);
		$this->assertSame(1, $result['metrics']['pending_count']);
		$this->assertSame(40, $result['metrics']['total_hours']);
	}
}
