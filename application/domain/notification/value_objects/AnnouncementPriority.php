<?php

namespace app\domain\notification\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Immutable Value Object representing an announcement priority level.
 */
final class AnnouncementPriority
{
	public const NORMAL = 'normal';
	public const IMPORTANT = 'important';
	public const URGENT = 'urgent';

	public const ALL = [
		self::NORMAL,
		self::IMPORTANT,
		self::URGENT,
	];

	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $value Priority slug ('normal', 'important', 'urgent')
	 * @throws ValidationException When priority is invalid
	 */
	public function __construct(string $value)
	{
		$normalized = strtolower(trim($value));
		if (!in_array($normalized, self::ALL, true)) {
			throw new ValidationException("Invalid announcement priority");
		}

		$this->value = $normalized;
	}

	/**
	 * Create a normal priority instance.
	 *
	 * @return self
	 */
	public static function normal(): self
	{
		return new self(self::NORMAL);
	}

	/**
	 * Create an important priority instance.
	 *
	 * @return self
	 */
	public static function important(): self
	{
		return new self(self::IMPORTANT);
	}

	/**
	 * Create an urgent priority instance.
	 *
	 * @return self
	 */
	public static function urgent(): self
	{
		return new self(self::URGENT);
	}

	/**
	 * Get the string value of the priority.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
	}

	/**
	 * Check equality with another AnnouncementPriority Value Object.
	 *
	 * @param AnnouncementPriority $other Other priority instance
	 * @return bool
	 */
	public function equals(AnnouncementPriority $other): bool
	{
		return $this->value === $other->value;
	}

	/**
	 * Convert the priority to string.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->value;
	}
}
