<?php

namespace tests\unit\usecases\enrollment;

use app\domain\enrollment\Enrollment;
use app\domain\enrollment\EnrollmentCurriculumSnapshot;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ForbiddenException;
use app\usecases\enrollment\GetEnrollmentMandatoryCurriculumUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockEnrollmentCurriculumSnapshotRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for GetEnrollmentMandatoryCurriculumUseCase.
 */
class GetEnrollmentMandatoryCurriculumUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockEnrollmentCurriculumSnapshotRepository $snapshot_repository;
	private GetEnrollmentMandatoryCurriculumUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->snapshot_repository = new MockEnrollmentCurriculumSnapshotRepository();
		$this->use_case = new GetEnrollmentMandatoryCurriculumUseCase($this->enrollment_repository, $this->snapshot_repository);
	}

	/**
	 * Test owner student retrieves immutable curriculum snapshot.
	 *
	 * @return void
	 */
	public function test_owner_retrieves_snapshot(): void
	{
		$enrollment = $this->enrollment_repository->save(Enrollment::create(10, 2, EnrollmentOrigin::free(), EnrollmentStatus::active()));
		$this->snapshot_repository->save(EnrollmentCurriculumSnapshot::create(
			$enrollment->get_id(),
			2,
			null,
			['modules' => []]
		));

		$snapshot = $this->use_case->execute($enrollment->get_id(), 10, false);

		$this->assertSame($enrollment->get_id(), $snapshot->get_enrollment_id());
	}

	/**
	 * Test another student receives ForbiddenException.
	 *
	 * @return void
	 */
	public function test_other_student_is_forbidden(): void
	{
		$enrollment = $this->enrollment_repository->save(Enrollment::create(10, 2, EnrollmentOrigin::free(), EnrollmentStatus::active()));
		$this->snapshot_repository->save(EnrollmentCurriculumSnapshot::create(
			$enrollment->get_id(),
			2,
			null,
			['modules' => []]
		));

		$this->expectException(ForbiddenException::class);
		$this->use_case->execute($enrollment->get_id(), 99, false);
	}
}
