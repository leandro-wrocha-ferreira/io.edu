<?php

namespace app\domain\enrollment\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing the acquisition origin of an enrollment.
 */
final class EnrollmentOrigin
{
	public const FREE = 'free';
	public const ONE_TIME = 'one_time';
	public const SUBSCRIPTION = 'subscription';
	public const MANUAL = 'manual';

	public const ALL = [
		self::FREE,
		self::ONE_TIME,
		self::SUBSCRIPTION,
		self::MANUAL,
	];

	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $value Raw origin value
	 * @throws ValidationException When origin is invalid
	 */
	public function __construct(string $value)
	{
		$clean = strtolower(trim($value));
		if (!in_array($clean, self::ALL, true)) {
			throw new ValidationException("Invalid enrollment origin");
		}

		$this->value = $clean;
	}

	/**
	 * Create free origin.
	 *
	 * @return self
	 */
	public static function free(): self
	{
		return new self(self::FREE);
	}

	/**
	 * Create one-time origin.
	 *
	 * @return self
	 */
	public static function one_time(): self
	{
		return new self(self::ONE_TIME);
	}

	/**
	 * Create subscription origin.
	 *
	 * @return self
	 */
	public static function subscription(): self
	{
		return new self(self::SUBSCRIPTION);
	}

	/**
	 * Create manual origin.
	 *
	 * @return self
	 */
	public static function manual(): self
	{
		return new self(self::MANUAL);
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
