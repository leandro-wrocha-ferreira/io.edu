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
 * Use case for creating a new CourseClass (cohort).
 */
class CreateCourseClassUseCase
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
	 * Execute class creation.
	 *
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
	 * @throws NotFoundException When linked course is not found
	 */
	public function execute(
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
		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null || $course->is_deleted()) {
			throw new NotFoundException("Course not found");
		}

		$course_class = CourseClass::create(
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

		return $this->class_repository->create($course_class);
	}
}
