<?php

namespace app\domain\sales\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing the status of a SubscriptionCycle.
 */
final class CycleStatus
{
	public const PENDING = 'pending';
	public const PAID = 'paid';
	public const PARTIALLY_PAID = 'partially_paid';
	public const OVERDUE = 'overdue';
	public const FAILED = 'failed';
	public const CANCELED = 'canceled';
	public const REFUNDED = 'refunded';

	public const ALL = [
		self::PENDING,
		self::PAID,
		self::PARTIALLY_PAID,
		self::OVERDUE,
		self::FAILED,
		self::CANCELED,
		self::REFUNDED,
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

	public function get_value(): string
	{
		return $this->value;
	}

	public function __toString(): string
	{
		return $this->value;
	}
}
