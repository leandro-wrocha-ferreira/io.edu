<?php

namespace tests\unit\mocks\repositories;

use app\domain\course_class\CourseClass;
use app\domain\course_class\repositories\ClassRepositoryInterface;

/**
 * Shared Mock repository for CourseClass UseCases testing.
 */
class MockClassRepository implements ClassRepositoryInterface
{
	/** @var array<CourseClass> */
	private array $classes = [];

	/**
	 * Find a class by ID.
	 *
	 * @param int $id Class ID
	 * @return CourseClass|null
	 */
	public function find_by_id(int $id): ?CourseClass
	{
		foreach ($this->classes as $course_class) {
			if ($course_class->get_id() === $id && !$course_class->is_deleted()) {
				return $course_class;
			}
		}

		return null;
	}

	/**
	 * Find classes with pagination and filters.
	 *
	 * @param int $start
	 * @param int $length
	 * @param string $search
	 * @param string $order_col
	 * @param string $order_dir
	 * @param int|null $course_id
	 * @param string|null $status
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
		$filtered = array_filter($this->classes, function (CourseClass $course_class) use ($search, $course_id, $status) {
			if ($course_class->is_deleted()) {
				return false;
			}
			if ($course_id !== null && $course_class->get_course_id() !== $course_id) {
				return false;
			}
			if ($status !== null && $status !== '' && (string) $course_class->get_status() !== $status) {
				return false;
			}
			if ($search !== '' && stripos($course_class->get_name(), $search) === false) {
				return false;
			}
			return true;
		});

		$total_filtered = count($filtered);
		$sliced = array_slice(array_values($filtered), $start, $length);

		return [
			'data' => $sliced,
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
		$active = array_filter($this->classes, function (CourseClass $course_class) {
			return !$course_class->is_deleted();
		});

		return count($active);
	}

	/**
	 * Create a new class record.
	 *
	 * @param CourseClass $course_class
	 * @return CourseClass
	 */
	public function create(CourseClass $course_class): CourseClass
	{
		return $this->save($course_class);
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
			$new_id = count($this->classes) + 1;
			$persisted = CourseClass::create(
				$course_class->get_course_id(),
				$course_class->get_name(),
				$course_class->get_description(),
				$course_class->get_status(),
				$course_class->get_enrollment_limit(),
				$course_class->get_enrollment_starts_at(),
				$course_class->get_enrollment_ends_at(),
				$course_class->get_starts_at(),
				$course_class->get_ends_at(),
				$new_id,
				$course_class->get_created_at(),
				$course_class->get_updated_at(),
				$course_class->get_deleted_at(),
				$course_class->get_course_title()
			);
			$this->classes[] = $persisted;
			return $persisted;
		}

		foreach ($this->classes as $index => $existing) {
			if ($existing->get_id() === $course_class->get_id()) {
				$this->classes[$index] = $course_class;
				return $course_class;
			}
		}

		$this->classes[] = $course_class;
		return $course_class;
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
	 * Find a class by ID for update.
	 *
	 * @param int $id Class ID
	 * @return CourseClass|null
	 */
	public function find_by_id_for_update(int $id): ?CourseClass
	{
		return $this->find_by_id($id);
	}

	/**
	 * Find all classes with open_enrollment status for a course.
	 *
	 * @param int $course_id Course ID
	 * @return array<CourseClass>
	 */
	public function find_open_by_course_id(int $course_id): array
	{
		$result = [];
		foreach ($this->classes as $course_class) {
			if (!$course_class->is_deleted() && $course_class->get_course_id() === $course_id && (string) $course_class->get_status() === 'open_enrollment') {
				$result[] = $course_class;
			}
		}

		return $result;
	}

	/**
	 * Count non-deleted classes linked to a course.
	 *
	 * @param int $course_id Course ID
	 * @return int
	 */
	public function count_by_course_id(int $course_id): int
	{
		$count = 0;
		foreach ($this->classes as $course_class) {
			if (!$course_class->is_deleted() && $course_class->get_course_id() === $course_id) {
				$count++;
			}
		}

		return $count;
	}
}
