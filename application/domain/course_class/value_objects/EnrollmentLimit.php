<?php

namespace app\domain\course_class\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing class student enrollment capacity.
 *
 * Enforces that limited classes specify a positive max_students count.
 * Immutable by design.
 */
final class EnrollmentLimit
{
	public const TYPE_UNLIMITED = 'unlimited';
	public const TYPE_LIMITED = 'limited';

	public const ALL_TYPES = [
		self::TYPE_UNLIMITED,
		self::TYPE_LIMITED,
	];

	/**
	 * Limit type.
	 *
	 * @var string
	 */
	private string $type;

	/**
	 * Maximum students (when type is limited).
	 *
	 * @var int|null
	 */
	private ?int $max_students = null;

	/**
	 * Constructor.
	 *
	 * @param string $type Limit type ('unlimited' or 'limited')
	 * @param int|null $max_students Maximum number of students
	 * @throws ValidationException When limit type or max_students is invalid
	 */
	public function __construct(string $type, ?int $max_students = null)
	{
		$normalized_type = trim(strtolower($type));
		if (!in_array($normalized_type, self::ALL_TYPES, true)) {
			throw new ValidationException("Max students must be greater than zero for limited classes");
		}

		if ($normalized_type === self::TYPE_LIMITED) {
			if ($max_students === null || $max_students <= 0) {
				throw new ValidationException("Max students must be greater than zero for limited classes");
			}
			$this->max_students = $max_students;
		} else {
			$this->max_students = null;
		}

		$this->type = $normalized_type;
	}

	/**
	 * Create an unlimited enrollment limit.
	 *
	 * @return self
	 */
	public static function unlimited(): self
	{
		return new self(self::TYPE_UNLIMITED);
	}

	/**
	 * Create a limited enrollment limit.
	 *
	 * @param int $max_students
	 * @return self
	 */
	public static function limited(int $max_students): self
	{
		return new self(self::TYPE_LIMITED, $max_students);
	}

	/**
	 * Check if enrollment is unlimited.
	 *
	 * @return bool
	 */
	public function is_unlimited(): bool
	{
		return $this->type === self::TYPE_UNLIMITED;
	}

	/**
	 * Check if enrollment is limited.
	 *
	 * @return bool
	 */
	public function is_limited(): bool
	{
		return $this->type === self::TYPE_LIMITED;
	}

	/**
	 * Get the limit type.
	 *
	 * @return string
	 */
	public function get_type(): string
	{
		return $this->type;
	}

	/**
	 * Get the maximum number of students.
	 *
	 * @return int|null
	 */
	public function get_max_students(): ?int
	{
		return $this->max_students;
	}

	/**
	 * String representation.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		if ($this->is_unlimited()) {
			return self::TYPE_UNLIMITED;
		}

		return self::TYPE_LIMITED . ':' . (string) $this->max_students;
	}
}
