<?php

namespace app\domain\enrollment\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing the lifecycle status of a student enrollment.
 */
final class EnrollmentStatus
{
	public const PENDING_PAYMENT = 'pending_payment';
	public const ACTIVE = 'active';
	public const SUSPENDED = 'suspended';
	public const EXPIRED = 'expired';
	public const CANCELED = 'canceled';
	public const REFUNDED = 'refunded';

	public const ALL = [
		self::PENDING_PAYMENT,
		self::ACTIVE,
		self::SUSPENDED,
		self::EXPIRED,
		self::CANCELED,
		self::REFUNDED,
	];

	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $value Raw status value
	 * @throws ValidationException When status is invalid
	 */
	public function __construct(string $value)
	{
		$clean = strtolower(trim($value));
		if (!in_array($clean, self::ALL, true)) {
			throw new ValidationException("Invalid enrollment status");
		}

		$this->value = $clean;
	}

	/**
	 * Create pending payment status.
	 *
	 * @return self
	 */
	public static function pending_payment(): self
	{
		return new self(self::PENDING_PAYMENT);
	}

	/**
	 * Create active status.
	 *
	 * @return self
	 */
	public static function active(): self
	{
		return new self(self::ACTIVE);
	}

	/**
	 * Create suspended status.
	 *
	 * @return self
	 */
	public static function suspended(): self
	{
		return new self(self::SUSPENDED);
	}

	/**
	 * Create expired status.
	 *
	 * @return self
	 */
	public static function expired(): self
	{
		return new self(self::EXPIRED);
	}

	/**
	 * Create canceled status.
	 *
	 * @return self
	 */
	public static function canceled(): self
	{
		return new self(self::CANCELED);
	}

	/**
	 * Create refunded status.
	 *
	 * @return self
	 */
	public static function refunded(): self
	{
		return new self(self::REFUNDED);
	}

	/**
	 * Check if status is active.
	 *
	 * @return bool
	 */
	public function is_active(): bool
	{
		return $this->value === self::ACTIVE;
	}

	/**
	 * Check if status is pending payment.
	 *
	 * @return bool
	 */
	public function is_pending_payment(): bool
	{
		return $this->value === self::PENDING_PAYMENT;
	}

	/**
	 * Check if status is suspended.
	 *
	 * @return bool
	 */
	public function is_suspended(): bool
	{
		return $this->value === self::SUSPENDED;
	}

	/**
	 * Get raw string value.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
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
