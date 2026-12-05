<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\enrollment\EnrollmentCurriculumSnapshot;
use app\domain\enrollment\repositories\EnrollmentCurriculumSnapshotRepositoryInterface;
use app\models\dtos\EnrollmentCurriculumSnapshotDatabase;
use app\models\mappers\EnrollmentCurriculumSnapshotMapper;

/**
 * Enrollment curriculum snapshot model implementing EnrollmentCurriculumSnapshotRepositoryInterface.
 */
class Enrollment_curriculum_snapshot_model extends MY_Model implements EnrollmentCurriculumSnapshotRepositoryInterface
{
	protected string $table = 'enrollment_curriculum_snapshots';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_id(int $enrollment_id): ?EnrollmentCurriculumSnapshot
	{
		$row = $this->db
			->where('enrollment_id', $enrollment_id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return EnrollmentCurriculumSnapshotMapper::to_entity(new EnrollmentCurriculumSnapshotDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(EnrollmentCurriculumSnapshot $snapshot): EnrollmentCurriculumSnapshot
	{
		$data = EnrollmentCurriculumSnapshotMapper::to_database_create($snapshot);
		$this->insert($data);

		return $this->find_by_enrollment_id($snapshot->get_enrollment_id()) ?? $snapshot;
	}
}
