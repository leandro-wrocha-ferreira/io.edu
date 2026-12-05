<?php

namespace app\domain\certificate\repositories;

use app\domain\certificate\Certificate;

/**
 * Repository interface for Certificate persistence.
 */
interface CertificateRepositoryInterface
{
	/**
	 * Find a certificate by ID.
	 *
	 * @param int $id Certificate ID
	 * @return Certificate|null
	 */
	public function find_by_id(int $id): ?Certificate;

	/**
	 * Find a certificate by enrollment ID.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @return Certificate|null
	 */
	public function find_by_enrollment_id(int $enrollment_id): ?Certificate;

	/**
	 * Find a certificate by student user ID and course ID.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @return Certificate|null
	 */
	public function find_by_user_and_course(int $user_id, int $course_id): ?Certificate;

	/**
	 * Find a certificate by its unique validation code.
	 *
	 * @param string $validation_code Validation code string
	 * @return Certificate|null
	 */
	public function find_by_validation_code(string $validation_code): ?Certificate;

	/**
	 * Find all issued certificates belonging to a student.
	 *
	 * @param int $user_id Student user ID
	 * @return array<Certificate>
	 */
	public function find_all_by_user(int $user_id): array;

	/**
	 * Save (insert or update) a certificate.
	 *
	 * @param Certificate $certificate Certificate entity
	 * @return Certificate
	 */
	public function save(Certificate $certificate): Certificate;
}
