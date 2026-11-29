<?php

namespace app\usecases\course_class;

use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course_class\CourseClass;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\domain\exceptions\NotFoundException;
use DateTime;

/**
 * Use case for updating an existing CourseClass (cohort).
 */
class UpdateCourseClassUseCase
{
	/** @var ClassRepositoryInterface */
	private ClassRepositoryInterface $class_repository;

	/** @var CourseRepositoryInterface */
	private CourseRepositoryInterface $course_repository;

	/**
	 * Constructor.
	 *
	 * @param ClassRepositoryInterface $class_repository
	 * @param CourseRepositoryInterface $course_repository
	 */
	public function __construct(
		ClassRepositoryInterface $class_repository,
		CourseRepositoryInterface $course_repository
	)
	{
		$this->class_repository = $class_repository;
		$this->course_repository = $course_repository;
	}

	/**
	 * Execute class update.
	 *
	 * @param int $class_id Class ID
	 * @param int $course_id Course ID
	 * @param string $name Class name
	 * @param string|null $description Optional description
	 * @param string $status Operational status slug
	 * @param string $enrollment_limit_type Limit type ('unlimited' or 'limited')
	 * @param int|null $max_students Maximum students when limited
	 * @param DateTime|null $enrollment_starts_at Enrollment window start
	 * @param DateTime|null $enrollment_ends_at Enrollment window end
	 * @param DateTime|null $starts_at Class period start
	 * @param DateTime|null $ends_at Class period end
	 * @return CourseClass
	 * @throws NotFoundException When class or course is not found
	 */
	public function execute(
		int $class_id,
		int $course_id,
		string $name,
		?string $description = null,
		string $status = ClassStatus::DRAFT,
		string $enrollment_limit_type = EnrollmentLimit::TYPE_UNLIMITED,
		?int $max_students = null,
		?DateTime $enrollment_starts_at = null,
		?DateTime $enrollment_ends_at = null,
		?DateTime $starts_at = null,
		?DateTime $ends_at = null
	): CourseClass
	{
		$course_class = $this->class_repository->find_by_id($class_id);
		if ($course_class === null || $course_class->is_deleted()) {
			throw new NotFoundException("Course class not found");
		}

		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null || $course->is_deleted()) {
			throw new NotFoundException("Course not found");
		}

		$course_class->update_details(
			$course_id,
			$name,
			$description,
			new ClassStatus($status),
			new EnrollmentLimit($enrollment_limit_type, $max_students),
			$enrollment_starts_at,
			$enrollment_ends_at,
			$starts_at,
			$ends_at
		);

		return $this->class_repository->save($course_class);
	}
}
