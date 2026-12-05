<?php

namespace app\domain\sales\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing the status of a sales Order.
 */
final class OrderStatus
{
	public const PENDING = 'pending';
	public const PAID = 'paid';
	public const PARTIALLY_PAID = 'partially_paid';
	public const FAILED = 'failed';
	public const CANCELED = 'canceled';
	public const REFUNDED = 'refunded';
	public const PARTIALLY_REFUNDED = 'partially_refunded';

	public const ALL = [
		self::PENDING,
		self::PAID,
		self::PARTIALLY_PAID,
		self::FAILED,
		self::CANCELED,
		self::REFUNDED,
		self::PARTIALLY_REFUNDED,
	];

	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $value Status string
	 * @throws ValidationException When status is invalid
	 */
	public function __construct(string $value)
	{
		$clean = strtolower(trim($value));
		if (!in_array($clean, self::ALL, true)) {
			throw new ValidationException("Validation failed");
		}

		$this->value = $clean;
	}

	public static function pending(): self
	{
		return new self(self::PENDING);
	}

	public static function paid(): self
	{
		return new self(self::PAID);
	}

	public static function partially_paid(): self
	{
		return new self(self::PARTIALLY_PAID);
	}

	public static function failed(): self
	{
		return new self(self::FAILED);
	}

	public static function canceled(): self
	{
		return new self(self::CANCELED);
	}

	public static function refunded(): self
	{
		return new self(self::REFUNDED);
	}

	public static function partially_refunded(): self
	{
		return new self(self::PARTIALLY_REFUNDED);
	}

	public function is_paid(): bool
	{
		return $this->value === self::PAID;
	}

	public function is_pending(): bool
	{
		return $this->value === self::PENDING;
	}

	public function get_value(): string
	{
		return $this->value;
	}

	public function __toString(): string
	{
		return $this->value;
	}
}
