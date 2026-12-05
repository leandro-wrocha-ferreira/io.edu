<?php

namespace app\usecases\enrollment;

use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;

/**
 * Use case for verifying active student enrollment before granting classroom access.
 */
class VerifyStudentCourseAccessUseCase
{
	private EnrollmentRepositoryInterface $enrollment_repository;
	private CourseRepositoryInterface $course_repository;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param CourseRepositoryInterface $course_repository
	 */
	public function __construct(
		EnrollmentRepositoryInterface $enrollment_repository,
		CourseRepositoryInterface $course_repository
	)
	{
		$this->enrollment_repository = $enrollment_repository;
		$this->course_repository = $course_repository;
	}

	/**
	 * Verify that a student has an active, non-expired enrollment for the course.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @return Enrollment
	 * @throws NotFoundException When course does not exist
	 * @throws ForbiddenException When student has no active enrollment
	 */
	public function execute(int $user_id, int $course_id): Enrollment
	{
		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null) {
			throw new NotFoundException("Course not found");
		}

		$enrollment = $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id);
		if ($enrollment === null || !$enrollment->is_currently_active()) {
			throw new ForbiddenException("You do not have an active enrollment for this course");
		}

		return $enrollment;
	}
}
