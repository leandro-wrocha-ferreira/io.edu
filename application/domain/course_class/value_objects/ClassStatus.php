<?php

namespace app\domain\course_class\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing a course class operational status.
 *
 * Immutable by design.
 */
final class ClassStatus
{
	public const DRAFT = 'draft';
	public const OPEN_ENROLLMENT = 'open_enrollment';
	public const IN_PROGRESS = 'in_progress';
	public const COMPLETED = 'completed';
	public const CANCELLED = 'cancelled';

	public const ALL = [
		self::DRAFT,
		self::OPEN_ENROLLMENT,
		self::IN_PROGRESS,
		self::COMPLETED,
		self::CANCELLED,
	];

	/**
	 * Status value.
	 *
	 * @var string
	 */
	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $status Status slug
	 * @throws ValidationException When status is invalid
	 */
	public function __construct(string $status)
	{
		$normalized = trim(strtolower($status));
		if (!in_array($normalized, self::ALL, true)) {
			throw new ValidationException("Invalid class status");
		}
		$this->value = $normalized;
	}

	/**
	 * Create draft status.
	 *
	 * @return self
	 */
	public static function draft(): self
	{
		return new self(self::DRAFT);
	}

	/**
	 * Create open_enrollment status.
	 *
	 * @return self
	 */
	public static function open_enrollment(): self
	{
		return new self(self::OPEN_ENROLLMENT);
	}

	/**
	 * Create in_progress status.
	 *
	 * @return self
	 */
	public static function in_progress(): self
	{
		return new self(self::IN_PROGRESS);
	}

	/**
	 * Create completed status.
	 *
	 * @return self
	 */
	public static function completed(): self
	{
		return new self(self::COMPLETED);
	}

	/**
	 * Create cancelled status.
	 *
	 * @return self
	 */
	public static function cancelled(): self
	{
		return new self(self::CANCELLED);
	}

	/**
	 * Check whether a status string is valid.
	 *
	 * @param string $status
	 * @return bool
	 */
	public static function is_valid(string $status): bool
	{
		return in_array(trim(strtolower($status)), self::ALL, true);
	}

	/**
	 * Get the raw status string.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
	}

	/**
	 * Check equality with another ClassStatus.
	 *
	 * @param self $other
	 * @return bool
	 */
	public function equals(self $other): bool
	{
		return $this->value === $other->value;
	}

	/**
	 * String representation.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->value;
	}
}
