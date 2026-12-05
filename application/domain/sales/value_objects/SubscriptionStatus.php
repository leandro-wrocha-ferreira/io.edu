<?php

namespace app\domain\sales\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing the status of a recurring Subscription.
 */
final class SubscriptionStatus
{
	public const PENDING = 'pending';
	public const ACTIVE = 'active';
	public const PAUSED = 'paused';
	public const CANCELED = 'canceled';
	public const EXPIRED = 'expired';

	public const ALL = [
		self::PENDING,
		self::ACTIVE,
		self::PAUSED,
		self::CANCELED,
		self::EXPIRED,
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

	public static function active(): self
	{
		return new self(self::ACTIVE);
	}

	public static function paused(): self
	{
		return new self(self::PAUSED);
	}

	public static function canceled(): self
	{
		return new self(self::CANCELED);
	}

	public static function expired(): self
	{
		return new self(self::EXPIRED);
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
