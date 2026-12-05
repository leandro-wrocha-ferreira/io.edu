<?php

namespace app\usecases\enrollment;

use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\NotFoundException;
use DateTime;

/**
 * Use case for activating an enrollment and calculating its access expiration date.
 */
class ActivateEnrollmentUseCase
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
	 * Activate an enrollment.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @param DateTime|null $cycle_ends_at Optional subscription cycle end date
	 * @return Enrollment
	 * @throws NotFoundException When enrollment or course is not found
	 */
	public function execute(int $enrollment_id, ?DateTime $cycle_ends_at = null): Enrollment
	{
		$enrollment = $this->enrollment_repository->find_by_id($enrollment_id);
		if ($enrollment === null) {
			throw new NotFoundException("Enrollment not found");
		}

		$expires_at = $cycle_ends_at;
		if ($expires_at === null && (string) $enrollment->get_origin() !== 'subscription') {
			$course = $this->course_repository->find_by_id($enrollment->get_course_id());
			if ($course === null) {
				throw new NotFoundException("Course not found");
			}

			$period = $course->get_access_period();
			if ($period->get_type() === 'limited_time' && $period->get_days() !== null && $period->get_days() > 0) {
				$expires_at = (new DateTime())->modify('+' . $period->get_days() . ' days');
			}
		}

		$enrollment->activate($expires_at);

		return $this->enrollment_repository->save($enrollment);
	}
}
