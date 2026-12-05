<?php

namespace app\domain\notification\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Immutable Value Object representing an announcement target audience type.
 */
final class TargetType
{
	public const ALL_STUDENTS = 'all_students';
	public const SINGLE_STUDENT = 'single_student';
	public const SELECTED_CLASS_STUDENTS = 'selected_class_students';
	public const ALL_CLASS_STUDENTS = 'all_class_students';
	public const ADMIN_ROLE = 'admin_role';

	public const ALL = [
		self::ALL_STUDENTS,
		self::SINGLE_STUDENT,
		self::SELECTED_CLASS_STUDENTS,
		self::ALL_CLASS_STUDENTS,
		self::ADMIN_ROLE,
	];

	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $value Target type slug
	 * @throws ValidationException When target type is invalid
	 */
	public function __construct(string $value)
	{
		$normalized = strtolower(trim($value));
		if (!in_array($normalized, self::ALL, true)) {
			throw new ValidationException("Invalid announcement target type");
		}

		$this->value = $normalized;
	}

	/**
	 * Create a TargetType for all active students.
	 *
	 * @return self
	 */
	public static function all_students(): self
	{
		return new self(self::ALL_STUDENTS);
	}

	/**
	 * Create a TargetType for a single student.
	 *
	 * @return self
	 */
	public static function single_student(): self
	{
		return new self(self::SINGLE_STUDENT);
	}

	/**
	 * Create a TargetType for selected students in a course or class.
	 *
	 * @return self
	 */
	public static function selected_class_students(): self
	{
		return new self(self::SELECTED_CLASS_STUDENTS);
	}

	/**
	 * Create a TargetType for all students in a course or class.
	 *
	 * @return self
	 */
	public static function all_class_students(): self
	{
		return new self(self::ALL_CLASS_STUDENTS);
	}

	/**
	 * Create a TargetType for members of an administrative role.
	 *
	 * @return self
	 */
	public static function admin_role(): self
	{
		return new self(self::ADMIN_ROLE);
	}

	/**
	 * Get the string value of the target type.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
	}

	/**
	 * Check if this target requires course or class context.
	 *
	 * @return bool
	 */
	public function requires_course_or_class(): bool
	{
		return in_array($this->value, [self::ALL_CLASS_STUDENTS, self::SELECTED_CLASS_STUDENTS], true);
	}

	/**
	 * Check if this target requires an administrative role.
	 *
	 * @return bool
	 */
	public function requires_admin_role(): bool
	{
		return $this->value === self::ADMIN_ROLE;
	}

	/**
	 * Check equality with another TargetType Value Object.
	 *
	 * @param TargetType $other Other target type instance
	 * @return bool
	 */
	public function equals(TargetType $other): bool
	{
		return $this->value === $other->value;
	}

	/**
	 * Convert the target type to string.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->value;
	}
}
