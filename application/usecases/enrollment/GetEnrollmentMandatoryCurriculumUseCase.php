<?php

namespace app\usecases\enrollment;

use app\domain\enrollment\EnrollmentCurriculumSnapshot;
use app\domain\enrollment\repositories\EnrollmentCurriculumSnapshotRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;

/**
 * Use case for retrieving the immutable mandatory curriculum snapshot of an enrollment.
 */
class GetEnrollmentMandatoryCurriculumUseCase
{
	private EnrollmentRepositoryInterface $enrollment_repository;
	private EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository
	 */
	public function __construct(
		EnrollmentRepositoryInterface $enrollment_repository,
		EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository
	)
	{
		$this->enrollment_repository = $enrollment_repository;
		$this->snapshot_repository = $snapshot_repository;
	}

	/**
	 * Retrieve mandatory curriculum snapshot verifying ownership.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @param int $user_id Authenticated user ID
	 * @param bool $is_admin Whether user has admin bypass
	 * @return EnrollmentCurriculumSnapshot
	 * @throws NotFoundException When enrollment or snapshot is not found
	 * @throws ForbiddenException When user does not own the enrollment
	 */
	public function execute(int $enrollment_id, int $user_id, bool $is_admin = false): EnrollmentCurriculumSnapshot
	{
		$enrollment = $this->enrollment_repository->find_by_id($enrollment_id);
		if ($enrollment === null) {
			throw new NotFoundException("Enrollment not found");
		}

		if (!$is_admin && $enrollment->get_user_id() !== $user_id) {
			throw new ForbiddenException("Access forbidden");
		}

		$snapshot = $this->snapshot_repository->find_by_enrollment_id($enrollment_id);
		if ($snapshot === null) {
			throw new NotFoundException("Enrollment curriculum snapshot not found");
		}

		return $snapshot;
	}
}
