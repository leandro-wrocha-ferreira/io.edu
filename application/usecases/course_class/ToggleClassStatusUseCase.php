<?php

namespace app\usecases\course_class;

use app\domain\course_class\CourseClass;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\exceptions\NotFoundException;

/**
 * Use case for changing the operational status of a CourseClass.
 */
class ToggleClassStatusUseCase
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
	 * Execute status change.
	 *
	 * @param int $class_id Class ID
	 * @param string $new_status Target status slug
	 * @return CourseClass
	 * @throws NotFoundException When class is not found
	 */
	public function execute(int $class_id, string $new_status): CourseClass
	{
		$course_class = $this->class_repository->find_by_id($class_id);
		if ($course_class === null || $course_class->is_deleted()) {
			throw new NotFoundException("Course class not found");
		}

		$course_class->change_status($new_status);

		return $this->class_repository->save($course_class);
	}
}
