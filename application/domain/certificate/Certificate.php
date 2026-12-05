<?php

namespace app\domain\certificate;

use app\domain\certificate\value_objects\ValidationCode;
use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing an immutable issued course completion Certificate.
 */
final class Certificate
{
	private ?int $id = null;
	private int $user_id;
	private int $course_id;
	private int $enrollment_id;
	private ValidationCode $validation_code;
	private string $student_name_snapshot;
	private string $course_title_snapshot;
	private ?int $workload_hours_snapshot = null;
	private string $institution_name_snapshot;
	private DateTime $completed_at;
	private DateTime $issued_at;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;

	/**
	 * Private constructor.
	 */
	private function __construct()
	{
	}

	/**
	 * Create an immutable Certificate domain entity.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param int $enrollment_id Originating enrollment ID
	 * @param ValidationCode|string $validation_code Unique validation code
	 * @param string $student_name_snapshot Frozen student full name
	 * @param string $course_title_snapshot Frozen course title
	 * @param int|null $workload_hours_snapshot Frozen workload hours
	 * @param string $institution_name_snapshot Frozen institution name
	 * @param DateTime $completed_at Course completion timestamp
	 * @param DateTime|null $issued_at Certificate issuance timestamp
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Soft deletion timestamp
	 * @return self
	 * @throws ValidationException When domain invariants are violated
	 */
	public static function create(
		int $user_id,
		int $course_id,
		int $enrollment_id,
		ValidationCode|string $validation_code,
		string $student_name_snapshot,
		string $course_title_snapshot,
		?int $workload_hours_snapshot,
		string $institution_name_snapshot,
		DateTime $completed_at,
		?DateTime $issued_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null
	): self
	{
		if ($user_id <= 0 || $course_id <= 0 || $enrollment_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$clean_student_name = trim($student_name_snapshot);
		if ($clean_student_name === '') {
			throw new ValidationException("Student name snapshot cannot be empty");
		}

		$clean_course_title = trim($course_title_snapshot);
		if ($clean_course_title === '') {
			throw new ValidationException("Course title snapshot cannot be empty");
		}

		$clean_institution_name = trim($institution_name_snapshot);
		if ($clean_institution_name === '') {
			throw new ValidationException("Institution name snapshot cannot be empty");
		}

		if ($workload_hours_snapshot !== null && $workload_hours_snapshot < 0) {
			throw new ValidationException("Workload hours cannot be negative");
		}

		$code = $validation_code instanceof ValidationCode
			? $validation_code
			: new ValidationCode($validation_code);

		$now = new DateTime();

		$certificate = new self();
		$certificate->id = $id;
		$certificate->user_id = $user_id;
		$certificate->course_id = $course_id;
		$certificate->enrollment_id = $enrollment_id;
		$certificate->validation_code = $code;
		$certificate->student_name_snapshot = $clean_student_name;
		$certificate->course_title_snapshot = $clean_course_title;
		$certificate->workload_hours_snapshot = $workload_hours_snapshot;
		$certificate->institution_name_snapshot = $clean_institution_name;
		$certificate->completed_at = $completed_at;
		$certificate->issued_at = $issued_at ?? $now;
		$certificate->created_at = $created_at ?? $now;
		$certificate->updated_at = $updated_at ?? ($id === null ? $now : null);
		$certificate->deleted_at = $deleted_at;

		return $certificate;
	}

	/**
	 * Check whether the certificate belongs to a given user ID.
	 *
	 * @param int $user_id Student user ID
	 * @return bool
	 */
	public function belongs_to(int $user_id): bool
	{
		return $this->user_id === $user_id;
	}

	/**
	 * Check whether the certificate can be accessed by the given user or admin.
	 *
	 * @param int $user_id Authenticated user ID
	 * @param bool $is_admin Whether user has admin privileges
	 * @return bool
	 */
	public function is_accessible_by(int $user_id, bool $is_admin = false): bool
	{
		return $is_admin || $this->belongs_to($user_id);
	}

	/**
	 * Get certificate ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get owner user ID.
	 *
	 * @return int
	 */
	public function get_user_id(): int
	{
		return $this->user_id;
	}

	/**
	 * Get course ID.
	 *
	 * @return int
	 */
	public function get_course_id(): int
	{
		return $this->course_id;
	}

	/**
	 * Get originating enrollment ID.
	 *
	 * @return int
	 */
	public function get_enrollment_id(): int
	{
		return $this->enrollment_id;
	}

	/**
	 * Get validation code VO.
	 *
	 * @return ValidationCode
	 */
	public function get_validation_code(): ValidationCode
	{
		return $this->validation_code;
	}

	/**
	 * Get frozen student name snapshot.
	 *
	 * @return string
	 */
	public function get_student_name_snapshot(): string
	{
		return $this->student_name_snapshot;
	}

	/**
	 * Get frozen course title snapshot.
	 *
	 * @return string
	 */
	public function get_course_title_snapshot(): string
	{
		return $this->course_title_snapshot;
	}

	/**
	 * Get frozen workload hours snapshot.
	 *
	 * @return int|null
	 */
	public function get_workload_hours_snapshot(): ?int
	{
		return $this->workload_hours_snapshot;
	}

	/**
	 * Get frozen institution name snapshot.
	 *
	 * @return string
	 */
	public function get_institution_name_snapshot(): string
	{
		return $this->institution_name_snapshot;
	}

	/**
	 * Get course completion timestamp.
	 *
	 * @return DateTime
	 */
	public function get_completed_at(): DateTime
	{
		return $this->completed_at;
	}

	/**
	 * Get certificate issuance timestamp.
	 *
	 * @return DateTime
	 */
	public function get_issued_at(): DateTime
	{
		return $this->issued_at;
	}

	/**
	 * Get creation timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	/**
	 * Get update timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}

	/**
	 * Get deletion timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}
}
