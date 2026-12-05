<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\enrollment\Enrollment;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\models\dtos\EnrollmentDatabase;
use app\models\mappers\EnrollmentMapper;
use app\models\mappers\UserMapper;

/**
 * Enrollment model implementing EnrollmentRepositoryInterface.
 */
class Enrollment_model extends MY_Model implements EnrollmentRepositoryInterface
{
	protected string $table = 'enrollments';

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
	public function find_by_id(int $id): ?Enrollment
	{
		$row = $this->db
			->where('id', $id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return EnrollmentMapper::to_entity(new EnrollmentDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_order_id(int $order_id): ?Enrollment
	{
		$row = $this->db
			->where('order_id', $order_id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return EnrollmentMapper::to_entity(new EnrollmentDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_order_id(int $order_id): array
	{
		$rows = $this->db
			->where('order_id', $order_id)
			->where('deleted_at IS NULL', null, false)
			->order_by('id', 'ASC')
			->get($this->table)
			->result_array();

		return EnrollmentMapper::to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_subscription_id(int $subscription_id): ?Enrollment
	{
		$row = $this->db
			->where('subscription_id', $subscription_id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return EnrollmentMapper::to_entity(new EnrollmentDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_active_or_pending_by_user_and_course(int $user_id, int $course_id): ?Enrollment
	{
		$row = $this->db
			->where('user_id', $user_id)
			->where('course_id', $course_id)
			->where_in('status', [EnrollmentStatus::ACTIVE, EnrollmentStatus::PENDING_PAYMENT])
			->where('deleted_at IS NULL', null, false)
			->order_by('id', 'DESC')
			->limit(1)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return EnrollmentMapper::to_entity(new EnrollmentDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_user(int $user_id): array
	{
		$rows = $this->db
			->where('user_id', $user_id)
			->where('deleted_at IS NULL', null, false)
			->order_by('created_at', 'DESC')
			->get($this->table)
			->result_array();

		return EnrollmentMapper::to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function count_occupied_seats_by_class(int $class_id): int
	{
		return (int) $this->db
			->where('class_id', $class_id)
			->where_in('status', [EnrollmentStatus::ACTIVE, EnrollmentStatus::PENDING_PAYMENT])
			->where('deleted_at IS NULL', null, false)
			->count_all_results($this->table);
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Enrollment $enrollment): Enrollment
	{
		if ($enrollment->get_id() === null) {
			$data = EnrollmentMapper::to_database_create($enrollment);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $enrollment;
		}

		$data = EnrollmentMapper::to_database_update($enrollment);
		$this->update($data, ['id' => $enrollment->get_id()]);
		return $this->find_by_id((int) $enrollment->get_id()) ?? $enrollment;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_active_student_ids_by_course_or_class(?int $course_id, ?int $class_id): array
	{
		if (($course_id === null || $course_id <= 0) && ($class_id === null || $class_id <= 0)) {
			return [];
		}

		$this->db->distinct()
			->select('users.id')
			->from($this->table)
			->join('users', 'users.id = enrollments.user_id', 'inner')
			->where('enrollments.status', EnrollmentStatus::ACTIVE)
			->where('enrollments.deleted_at IS NULL', null, false)
			->where('users.is_active', 1)
			->where('users.deleted_at IS NULL', null, false);

		if ($class_id !== null && $class_id > 0) {
			$this->db->where('enrollments.class_id', $class_id);
		}

		if ($course_id !== null && $course_id > 0) {
			$this->db->where('enrollments.course_id', $course_id);
		}

		$rows = $this->db
			->order_by('users.id', 'ASC')
			->get()
			->result_array();

		return array_map('intval', array_column($rows, 'id'));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_active_students_by_course_or_class(?int $course_id, ?int $class_id): array
	{
		if (($course_id === null || $course_id <= 0) && ($class_id === null || $class_id <= 0)) {
			return [];
		}

		$this->db->distinct()
			->select('users.*')
			->from($this->table)
			->join('users', 'users.id = enrollments.user_id', 'inner')
			->where('enrollments.status', EnrollmentStatus::ACTIVE)
			->where('enrollments.deleted_at IS NULL', null, false)
			->where('users.is_active', 1)
			->where('users.deleted_at IS NULL', null, false);

		if ($class_id !== null && $class_id > 0) {
			$this->db->where('enrollments.class_id', $class_id);
		}

		if ($course_id !== null && $course_id > 0) {
			$this->db->where('enrollments.course_id', $course_id);
		}

		$rows = $this->db
			->order_by('users.name', 'ASC')
			->get()
			->result_array();

		return UserMapper::to_entities($rows);
	}
}
