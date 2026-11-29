<?php

namespace app\usecases\course_class;

use app\domain\course_class\CourseClass;
use app\domain\course_class\repositories\ClassRepositoryInterface;

/**
 * Use case for listing CourseClass records with pagination, search, and filters.
 */
class ListCourseClassesUseCase
{
	/** @var ClassRepositoryInterface */
	private ClassRepositoryInterface $class_repository;

	/**
	 * Constructor.
	 *
	 * @param ClassRepositoryInterface $class_repository
	 */
	public function __construct(ClassRepositoryInterface $class_repository)
	{
		$this->class_repository = $class_repository;
	}

	/**
	 * Execute paginated listing.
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
	public function execute(
		int $start = 0,
		int $length = 25,
		string $search = '',
		string $order_col = 'id',
		string $order_dir = 'DESC',
		?int $course_id = null,
		?string $status = null
	): array
	{
		return $this->class_repository->find_paginated(
			$start,
			$length,
			$search,
			$order_col,
			$order_dir,
			$course_id,
			$status
		);
	}
}
