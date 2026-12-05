<?php

namespace app\domain\sales\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing the lifecycle status of a shopping Cart.
 */
final class CartStatus
{
	public const ACTIVE = 'active';
	public const CONVERTED = 'converted';
	public const ABANDONED = 'abandoned';

	public const ALL = [
		self::ACTIVE,
		self::CONVERTED,
		self::ABANDONED,
	];

	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $value Cart status string
	 * @throws ValidationException When status is invalid
	 */
	public function __construct(string $value)
	{
		$clean = strtolower(trim($value));
		if (!in_array($clean, self::ALL, true)) {
			throw new ValidationException("Invalid cart status");
		}

		$this->value = $clean;
	}

	/**
	 * Create an active status instance.
	 *
	 * @return self
	 */
	public static function active(): self
	{
		return new self(self::ACTIVE);
	}

	/**
	 * Create a converted status instance.
	 *
	 * @return self
	 */
	public static function converted(): self
	{
		return new self(self::CONVERTED);
	}

	/**
	 * Create an abandoned status instance.
	 *
	 * @return self
	 */
	public static function abandoned(): self
	{
		return new self(self::ABANDONED);
	}

	/**
	 * Check whether the status is active.
	 *
	 * @return bool
	 */
	public function is_active(): bool
	{
		return $this->value === self::ACTIVE;
	}

	/**
	 * Check whether the status is converted.
	 *
	 * @return bool
	 */
	public function is_converted(): bool
	{
		return $this->value === self::CONVERTED;
	}

	/**
	 * Check whether the status is abandoned.
	 *
	 * @return bool
	 */
	public function is_abandoned(): bool
	{
		return $this->value === self::ABANDONED;
	}

	/**
	 * Compare equality with another CartStatus value object.
	 *
	 * @param CartStatus $other Another CartStatus instance
	 * @return bool
	 */
	public function equals(CartStatus $other): bool
	{
		return $this->value === (string) $other;
	}

	/**
	 * Get raw status value.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
	}

	/**
	 * Convert value object to string.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->value;
	}
}
