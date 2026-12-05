<?php

namespace app\usecases\enrollment;

use app\domain\enrollment\Enrollment;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;

/**
 * Use case for transitioning enrollment lifecycle states (suspend, cancel, expire, refund).
 */
class UpdateEnrollmentStatusUseCase
{
	private EnrollmentRepositoryInterface $enrollment_repository;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 */
	public function __construct(EnrollmentRepositoryInterface $enrollment_repository)
	{
		$this->enrollment_repository = $enrollment_repository;
	}

	/**
	 * Apply a lifecycle action to an enrollment.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @param string $action Target action ('suspend'|'cancel'|'expire'|'refund')
	 * @return Enrollment
	 * @throws NotFoundException When enrollment is not found
	 * @throws ValidationException When action is unsupported
	 */
	public function execute(int $enrollment_id, string $action): Enrollment
	{
		$enrollment = $this->enrollment_repository->find_by_id($enrollment_id);
		if ($enrollment === null) {
			throw new NotFoundException("Enrollment not found");
		}

		match ($action) {
			'suspend' => $enrollment->suspend(),
			'cancel' => $enrollment->cancel(),
			'expire' => $enrollment->expire(),
			'refund' => $enrollment->mark_refunded(),
			default => throw new ValidationException("Invalid enrollment status"),
		};

		return $this->enrollment_repository->save($enrollment);
	}
}
