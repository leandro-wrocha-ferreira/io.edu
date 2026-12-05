<?php

namespace app\domain\course_class\repositories;

use app\domain\course_class\CourseClass;

/**
 * Repository interface for CourseClass persistence.
 */
interface ClassRepositoryInterface
{
	/**
	 * Find a class by ID.
	 *
	 * @param int $id Class ID
	 * @return CourseClass|null
	 */
	public function find_by_id(int $id): ?CourseClass;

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
	): array;

	/**
	 * Count all non-deleted classes.
	 *
	 * @return int
	 */
	public function count_all(): int;

	/**
	 * Create a new class record.
	 *
	 * @param CourseClass $course_class
	 * @return CourseClass
	 */
	public function create(CourseClass $course_class): CourseClass;

	/**
	 * Save (insert or update) a class record.
	 *
	 * @param CourseClass $course_class
	 * @return CourseClass
	 */
	public function save(CourseClass $course_class): CourseClass;

	/**
	 * Soft delete a class record.
	 *
	 * @param CourseClass $course_class
	 * @return CourseClass
	 */
	public function delete(CourseClass $course_class): CourseClass;

	/**
	 * Find a class by ID with a pessimistic row lock for update.
	 *
	 * @param int $id Class ID
	 * @return CourseClass|null
	 */
	public function find_by_id_for_update(int $id): ?CourseClass;

	/**
	 * Find all classes with open_enrollment status for a course.
	 *
	 * @param int $course_id Course ID
	 * @return array<CourseClass>
	 */
	public function find_open_by_course_id(int $course_id): array;

	/**
	 * Count non-deleted classes linked to a course.
	 *
	 * @param int $course_id Course ID
	 * @return int
	 */
	public function count_by_course_id(int $course_id): int;
}
