<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\course_class\CourseClass;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\models\dtos\CourseClassDatabase;
use app\models\mappers\CourseClassMapper;

/**
 * Course class model implementing ClassRepositoryInterface.
 *
 * Handles persistence for CourseClass entities using MY_Model pure data CRUD engine
 * and delegates translation to CourseClassMapper and CourseClassDatabase DTO.
 */
class Course_class_model extends MY_Model implements ClassRepositoryInterface
{
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'course_classes';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Find a class by its ID.
	 *
	 * @param int $id Class ID
	 * @return CourseClass|null
	 */
	public function find_by_id(int $id): ?CourseClass
	{
		$row = $this->db->select('course_classes.*, courses.title as course_title')
			->from($this->table)
			->join('courses', 'courses.id = course_classes.course_id', 'left')
			->where('course_classes.id', $id)
			->where('course_classes.deleted_at IS NULL', null, false)
			->get()
			->row_array();

		if ($row === null) {
			return null;
		}

		return CourseClassMapper::to_entity(new CourseClassDatabase($row));
	}

	/**
	 * Find classes with server-side pagination, search, and filters.
	 *
	 * @param int $start Offset
	 * @param int $length Page size
	 * @param string $search Global search term
	 * @param string $order_col Column name
	 * @param string $order_dir ASC or DESC
	 * @param int|null $course_id Optional course filter
	 * @param string|null $status Optional status filter
	 * @return array{data: array<CourseClass>, recordsFiltered: int}
	 */
	public function find_paginated(
		int $start,
		int $length,
		string $search,
		string $order_col,
		string $order_dir,
		?int $course_id = null,
		?string $status = null
	): array
	{
		$total_filtered = $this->_count_paginated($search, $course_id, $status);

		$allowed_columns = ['id', 'name', 'course_id', 'status', 'starts_at', 'created_at'];
		$order_column = in_array($order_col, $allowed_columns, true) ? 'course_classes.' . $order_col : 'course_classes.id';
		$order_direction = strtoupper($order_dir) === 'ASC' ? 'ASC' : 'DESC';

		$this->db->select('course_classes.*, courses.title as course_title')
			->from($this->table)
			->join('courses', 'courses.id = course_classes.course_id', 'left')
			->where('course_classes.deleted_at IS NULL', null, false);

		$this->_apply_filters($search, $course_id, $status);

		$rows = $this->db
			->order_by($order_column, $order_direction)
			->limit($length, $start)
			->get()
			->result_array();

		return [
			'data' => CourseClassMapper::to_entities($rows),
			'recordsFiltered' => $total_filtered,
		];
	}

	/**
	 * Count all non-deleted classes.
	 *
	 * @return int
	 */
	public function count_all(): int
	{
		$this->db->where('course_classes.deleted_at IS NULL', null, false);
		return parent::count_all();
	}

	/**
	 * Create a new class record.
	 *
	 * @param CourseClass $course_class
	 * @return CourseClass
	 */
	public function create(CourseClass $course_class): CourseClass
	{
		$data = CourseClassMapper::to_database_create($course_class);
		$inserted_id = parent::insert($data);

		return $this->find_by_id($inserted_id);
	}

	/**
	 * Save (insert or update) a class record.
	 *
	 * @param CourseClass $course_class
	 * @return CourseClass
	 */
	public function save(CourseClass $course_class): CourseClass
	{
		if ($course_class->get_id() === null) {
			return $this->create($course_class);
		}

		$data = CourseClassMapper::to_database_update($course_class);
		parent::update($data, ['id' => $course_class->get_id()]);

		return $this->find_by_id($course_class->get_id()) ?? $course_class;
	}

	/**
	 * Soft delete a class record.
	 *
	 * @param CourseClass $course_class
	 * @return CourseClass
	 */
	public function delete(CourseClass $course_class): CourseClass
	{
		$course_class->delete();
		return $this->save($course_class);
	}

	/**
	 * Find a class by ID with a pessimistic row lock for update.
	 *
	 * @param int $id Class ID
	 * @return CourseClass|null
	 */
	public function find_by_id_for_update(int $id): ?CourseClass
	{
		$sql = "SELECT course_classes.*, courses.title AS course_title
			FROM `course_classes`
			LEFT JOIN `courses` ON `courses`.`id` = `course_classes`.`course_id`
			WHERE `course_classes`.`id` = ?
			AND `course_classes`.`deleted_at` IS NULL
			LIMIT 1
			FOR UPDATE";

		$row = $this->db->query($sql, [$id])->row_array();
		if (!$row) {
			return null;
		}

		return CourseClassMapper::to_entity(new CourseClassDatabase($row));
	}

	/**
	 * Find all classes with open_enrollment status for a course.
	 *
	 * @param int $course_id Course ID
	 * @return array<CourseClass>
	 */
	public function find_open_by_course_id(int $course_id): array
	{
		$rows = $this->db->select('course_classes.*, courses.title AS course_title')
			->from($this->table)
			->join('courses', 'courses.id = course_classes.course_id', 'left')
			->where('course_classes.course_id', $course_id)
			->where('course_classes.status', 'open_enrollment')
			->where('course_classes.deleted_at IS NULL', null, false)
			->order_by('course_classes.starts_at', 'ASC')
			->get()
			->result_array();

		return CourseClassMapper::to_entities($rows);
	}

	/**
	 * Count non-deleted classes linked to a course.
	 *
	 * @param int $course_id Course ID
	 * @return int
	 */
	public function count_by_course_id(int $course_id): int
	{
		return (int) $this->db
			->where('course_id', $course_id)
			->where('deleted_at IS NULL', null, false)
			->count_all_results($this->table);
	}

	/**
	 * Count filtered classes for DataTables pagination.
	 *
	 * @param string $search Global search term
	 * @param int|null $course_id Course filter
	 * @param string|null $status Status filter
	 * @return int
	 */
	private function _count_paginated(string $search, ?int $course_id, ?string $status): int
	{
		$this->db->from($this->table)
			->join('courses', 'courses.id = course_classes.course_id', 'left')
			->where('course_classes.deleted_at IS NULL', null, false);

		$this->_apply_filters($search, $course_id, $status);

		return (int) $this->db->count_all_results();
	}

	/**
	 * Apply search and filter conditions to active Query Builder instance.
	 *
	 * @param string $search
	 * @param int|null $course_id
	 * @param string|null $status
	 * @return void
	 */
	private function _apply_filters(string $search, ?int $course_id, ?string $status): void
	{
		if ($course_id !== null && $course_id > 0) {
			$this->db->where('course_classes.course_id', $course_id);
		}

		if ($status !== null && $status !== '') {
			$this->db->where('course_classes.status', $status);
		}

		if ($search !== '') {
			$this->db->group_start()
				->like('course_classes.name', $search)
				->or_like('courses.title', $search)
				->group_end();
		}
	}
}
