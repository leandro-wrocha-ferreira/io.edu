<?php

namespace app\usecases\course_class;

use app\domain\course_class\CourseClass;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\exceptions\NotFoundException;

/**
 * Use case for retrieving a single CourseClass by ID.
 */
class GetCourseClassUseCase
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
	 * Execute class retrieval.
	 *
	 * @param int $class_id Class ID
	 * @return CourseClass
	 * @throws NotFoundException When class is not found
	 */
	public function execute(int $class_id): CourseClass
	{
		$course_class = $this->class_repository->find_by_id($class_id);
		if ($course_class === null || $course_class->is_deleted()) {
			throw new NotFoundException("Course class not found");
		}

		return $course_class;
	}
}
