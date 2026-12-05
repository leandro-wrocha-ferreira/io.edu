<?php

namespace tests\unit\mocks\repositories;

use app\domain\enrollment\EnrollmentCurriculumSnapshot;
use app\domain\enrollment\repositories\EnrollmentCurriculumSnapshotRepositoryInterface;
use app\models\dtos\EnrollmentCurriculumSnapshotDatabase;
use app\models\mappers\EnrollmentCurriculumSnapshotMapper;

/**
 * Shared mock repository for EnrollmentCurriculumSnapshot tests.
 */
class MockEnrollmentCurriculumSnapshotRepository implements EnrollmentCurriculumSnapshotRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_id(int $enrollment_id): ?EnrollmentCurriculumSnapshot
	{
		foreach ($this->rows as $row) {
			if ((int) $row['enrollment_id'] === $enrollment_id) {
				return EnrollmentCurriculumSnapshotMapper::to_entity(new EnrollmentCurriculumSnapshotDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(EnrollmentCurriculumSnapshot $snapshot): EnrollmentCurriculumSnapshot
	{
		$id = $this->auto_increment++;
		$data = EnrollmentCurriculumSnapshotMapper::to_database_create($snapshot);
		$data['id'] = $id;
		$data['created_at'] = date('Y-m-d H:i:s');
		$this->rows[$id] = $data;

		return $this->find_by_enrollment_id($snapshot->get_enrollment_id());
	}
}
