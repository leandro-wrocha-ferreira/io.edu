<?php

namespace app\domain\course_class;

use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing a Course Class (Cohort).
 *
 * Encapsulates capacity limits, enrollment/class temporal windows,
 * and status lifecycle invariants.
 */
final class CourseClass
{
	/**
	 * Unique identifier.
	 *
	 * @var int|null
	 */
	private ?int $id = null;

	/**
	 * Associated course ID.
	 *
	 * @var int
	 */
	private int $course_id;

	/**
	 * Associated course title (hydrated for display).
	 *
	 * @var string|null
	 */
	private ?string $course_title = null;

	/**
	 * Class name.
	 *
	 * @var string
	 */
	private string $name;

	/**
	 * Optional class description.
	 *
	 * @var string|null
	 */
	private ?string $description = null;

	/**
	 * Operational status Value Object.
	 *
	 * @var ClassStatus
	 */
	private ClassStatus $status;

	/**
	 * Enrollment capacity limit Value Object.
	 *
	 * @var EnrollmentLimit
	 */
	private EnrollmentLimit $enrollment_limit;

	/**
	 * Enrollment window start timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $enrollment_starts_at = null;

	/**
	 * Enrollment window end timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $enrollment_ends_at = null;

	/**
	 * Class period start timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $starts_at = null;

	/**
	 * Class period end timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $ends_at = null;

	/**
	 * Creation timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $created_at = null;

	/**
	 * Update timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $updated_at = null;

	/**
	 * Soft delete timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $deleted_at = null;

	/**
	 * Create a CourseClass domain entity.
	 *
	 * @param int $course_id Associated course ID
	 * @param string $name Class name
	 * @param string|null $description Optional description
	 * @param ClassStatus|string|null $status Operational status
	 * @param EnrollmentLimit|null $enrollment_limit Capacity limit
	 * @param DateTime|null $enrollment_starts_at Enrollment window start
	 * @param DateTime|null $enrollment_ends_at Enrollment window end
	 * @param DateTime|null $starts_at Class period start
	 * @param DateTime|null $ends_at Class period end
	 * @param int|null $id Class ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Soft delete timestamp
	 * @param string|null $course_title Optional hydrated course title
	 * @return self
	 * @throws ValidationException When domain invariants are violated
	 */
	public static function create(
		int $course_id,
		string $name,
		?string $description = null,
		ClassStatus|string|null $status = null,
		?EnrollmentLimit $enrollment_limit = null,
		?DateTime $enrollment_starts_at = null,
		?DateTime $enrollment_ends_at = null,
		?DateTime $starts_at = null,
		?DateTime $ends_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null,
		?string $course_title = null
	): self
	{
		$trimmed_name = trim($name);
		if ($trimmed_name === '') {
			throw new ValidationException("Class name cannot be empty");
		}

		self::validate_windows($enrollment_starts_at, $enrollment_ends_at, $starts_at, $ends_at);

		$course_class = new self();
		$course_class->id = $id;
		$course_class->course_id = $course_id;
		$course_class->course_title = $course_title;
		$course_class->name = $trimmed_name;
		$course_class->description = $description !== null ? (trim($description) !== '' ? trim($description) : null) : null;
		$course_class->status = $status instanceof ClassStatus ? $status : new ClassStatus($status ?? ClassStatus::DRAFT);
		$course_class->enrollment_limit = $enrollment_limit ?? EnrollmentLimit::unlimited();
		$course_class->enrollment_starts_at = $enrollment_starts_at;
		$course_class->enrollment_ends_at = $enrollment_ends_at;
		$course_class->starts_at = $starts_at;
		$course_class->ends_at = $ends_at;
		$course_class->created_at = $created_at ?? new DateTime();
		$course_class->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$course_class->deleted_at = $deleted_at;

		return $course_class;
	}

	/**
	 * Validate enrollment and class period date windows.
	 *
	 * @param DateTime|null $enrollment_starts_at
	 * @param DateTime|null $enrollment_ends_at
	 * @param DateTime|null $starts_at
	 * @param DateTime|null $ends_at
	 * @return void
	 * @throws ValidationException When end date is not after start date
	 */
	private static function validate_windows(
		?DateTime $enrollment_starts_at,
		?DateTime $enrollment_ends_at,
		?DateTime $starts_at,
		?DateTime $ends_at
	): void
	{
		if ($enrollment_starts_at !== null && $enrollment_ends_at !== null && $enrollment_ends_at <= $enrollment_starts_at) {
			throw new ValidationException("Enrollment end date must be after enrollment start date");
		}

		if ($starts_at !== null && $ends_at !== null && $ends_at <= $starts_at) {
			throw new ValidationException("Class end date must be after class start date");
		}
	}

	/**
	 * Update mutable class details.
	 *
	 * @param int $course_id Associated course ID
	 * @param string $name Class name
	 * @param string|null $description Description
	 * @param ClassStatus|string $status Status
	 * @param EnrollmentLimit $enrollment_limit Enrollment limit
	 * @param DateTime|null $enrollment_starts_at Enrollment window start
	 * @param DateTime|null $enrollment_ends_at Enrollment window end
	 * @param DateTime|null $starts_at Class period start
	 * @param DateTime|null $ends_at Class period end
	 * @return void
	 * @throws ValidationException When invariants fail
	 */
	public function update_details(
		int $course_id,
		string $name,
		?string $description,
		ClassStatus|string $status,
		EnrollmentLimit $enrollment_limit,
		?DateTime $enrollment_starts_at = null,
		?DateTime $enrollment_ends_at = null,
		?DateTime $starts_at = null,
		?DateTime $ends_at = null
	): void
	{
		$trimmed_name = trim($name);
		if ($trimmed_name === '') {
			throw new ValidationException("Class name cannot be empty");
		}

		self::validate_windows($enrollment_starts_at, $enrollment_ends_at, $starts_at, $ends_at);

		$this->course_id = $course_id;
		$this->name = $trimmed_name;
		$this->description = $description !== null ? (trim($description) !== '' ? trim($description) : null) : null;
		$this->status = $status instanceof ClassStatus ? $status : new ClassStatus($status);
		$this->enrollment_limit = $enrollment_limit;
		$this->enrollment_starts_at = $enrollment_starts_at;
		$this->enrollment_ends_at = $enrollment_ends_at;
		$this->starts_at = $starts_at;
		$this->ends_at = $ends_at;
		$this->updated_at = new DateTime();
	}

	/**
	 * Change the operational status of the class.
	 *
	 * @param ClassStatus|string $new_status
	 * @return void
	 * @throws ValidationException When status is invalid
	 */
	public function change_status(ClassStatus|string $new_status): void
	{
		$this->status = $new_status instanceof ClassStatus ? $new_status : new ClassStatus($new_status);
		$this->updated_at = new DateTime();
	}

	/**
	 * Get class ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get associated course ID.
	 *
	 * @return int
	 */
	public function get_course_id(): int
	{
		return $this->course_id;
	}

	/**
	 * Get hydrated course title.
	 *
	 * @return string|null
	 */
	public function get_course_title(): ?string
	{
		return $this->course_title;
	}

	/**
	 * Get class name.
	 *
	 * @return string
	 */
	public function get_name(): string
	{
		return $this->name;
	}

	/**
	 * Get class description.
	 *
	 * @return string|null
	 */
	public function get_description(): ?string
	{
		return $this->description;
	}

	/**
	 * Get status Value Object.
	 *
	 * @return ClassStatus
	 */
	public function get_status(): ClassStatus
	{
		return $this->status;
	}

	/**
	 * Get enrollment limit Value Object.
	 *
	 * @return EnrollmentLimit
	 */
	public function get_enrollment_limit(): EnrollmentLimit
	{
		return $this->enrollment_limit;
	}

	/**
	 * Get enrollment window start timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_enrollment_starts_at(): ?DateTime
	{
		return $this->enrollment_starts_at;
	}

	/**
	 * Get enrollment window end timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_enrollment_ends_at(): ?DateTime
	{
		return $this->enrollment_ends_at;
	}

	/**
	 * Get class start timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_starts_at(): ?DateTime
	{
		return $this->starts_at;
	}

	/**
	 * Get class end timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_ends_at(): ?DateTime
	{
		return $this->ends_at;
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
	 * Get soft delete timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}

	/**
	 * Check if class is soft-deleted.
	 *
	 * @return bool
	 */
	public function is_deleted(): bool
	{
		return $this->deleted_at !== null;
	}

	/**
	 * Soft delete the class.
	 *
	 * @return void
	 */
	public function delete(): void
	{
		$this->deleted_at = new DateTime();
		$this->updated_at = new DateTime();
	}

	/**
	 * Restore a soft-deleted class.
	 *
	 * @return void
	 */
	public function restore(): void
	{
		$this->deleted_at = null;
		$this->updated_at = new DateTime();
	}
}
