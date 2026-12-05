<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\enrollment\EnrollmentLessonProgress;
use app\domain\enrollment\repositories\EnrollmentLessonProgressRepositoryInterface;
use app\models\dtos\EnrollmentLessonProgressDatabase;
use app\models\mappers\EnrollmentLessonProgressMapper;

/**
 * Enrollment lesson progress model implementing EnrollmentLessonProgressRepositoryInterface.
 */
class Enrollment_lesson_progress_model extends MY_Model implements EnrollmentLessonProgressRepositoryInterface
{
	protected string $table = 'enrollment_lesson_progress';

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
	public function find_by_enrollment_id(int $enrollment_id): array
	{
		$rows = $this->db
			->where('enrollment_id', $enrollment_id)
			->get($this->table)
			->result_array();

		return EnrollmentLessonProgressMapper::to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_and_lesson(int $enrollment_id, int $lesson_id): ?EnrollmentLessonProgress
	{
		$row = $this->db
			->where('enrollment_id', $enrollment_id)
			->where('lesson_id', $lesson_id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return EnrollmentLessonProgressMapper::to_entity(new EnrollmentLessonProgressDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(EnrollmentLessonProgress $progress): EnrollmentLessonProgress
	{
		if ($progress->get_id() === null) {
			$data = EnrollmentLessonProgressMapper::to_database_create($progress);
			$this->insert($data);
		} else {
			$data = EnrollmentLessonProgressMapper::to_database_update($progress);
			$this->update($data, ['id' => $progress->get_id()]);
		}

		return $this->find_by_enrollment_and_lesson(
			$progress->get_enrollment_id(),
			$progress->get_lesson_id()
		) ?? $progress;
	}
}
