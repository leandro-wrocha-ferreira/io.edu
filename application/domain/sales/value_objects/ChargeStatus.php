<?php

namespace app\domain\sales\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing the status of a gateway Charge.
 */
final class ChargeStatus
{
	public const PENDING = 'pending';
	public const AUTHORIZED = 'authorized';
	public const PAID = 'paid';
	public const OVERDUE = 'overdue';
	public const FAILED = 'failed';
	public const CANCELED = 'canceled';
	public const REFUNDED = 'refunded';
	public const PARTIALLY_REFUNDED = 'partially_refunded';
	public const CHARGEBACK = 'chargeback';

	public const ALL = [
		self::PENDING,
		self::AUTHORIZED,
		self::PAID,
		self::OVERDUE,
		self::FAILED,
		self::CANCELED,
		self::REFUNDED,
		self::PARTIALLY_REFUNDED,
		self::CHARGEBACK,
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

	public function is_paid(): bool
	{
		return $this->value === self::PAID;
	}

	public function is_refunded_or_chargeback(): bool
	{
		return in_array($this->value, [self::REFUNDED, self::PARTIALLY_REFUNDED, self::CHARGEBACK], true);
	}

	public function is_overdue_or_failed(): bool
	{
		return in_array($this->value, [self::OVERDUE, self::FAILED, self::CANCELED], true);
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
