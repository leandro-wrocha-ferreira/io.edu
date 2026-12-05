<?php

namespace app\domain\enrollment\repositories;

use app\domain\enrollment\EnrollmentCurriculumSnapshot;

/**
 * Repository interface for EnrollmentCurriculumSnapshot persistence.
 */
interface EnrollmentCurriculumSnapshotRepositoryInterface
{
	/**
	 * Find the curriculum snapshot for a given enrollment ID.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @return EnrollmentCurriculumSnapshot|null
	 */
	public function find_by_enrollment_id(int $enrollment_id): ?EnrollmentCurriculumSnapshot;

	/**
	 * Save a new immutable curriculum snapshot.
	 *
	 * @param EnrollmentCurriculumSnapshot $snapshot Snapshot entity
	 * @return EnrollmentCurriculumSnapshot
	 */
	public function save(EnrollmentCurriculumSnapshot $snapshot): EnrollmentCurriculumSnapshot;
}
