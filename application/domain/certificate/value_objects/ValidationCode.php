<?php

namespace app\domain\certificate\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Value Object representing a unique certificate authenticity validation code.
 */
final class ValidationCode
{
	private const PATTERN = '/^CERT-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/';

	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $value Raw validation code
	 * @throws ValidationException When validation code format is invalid
	 */
	public function __construct(string $value)
	{
		$normalized = strtoupper(trim($value));
		if (preg_match(self::PATTERN, $normalized) !== 1) {
			throw new ValidationException("Validation failed");
		}

		$this->value = $normalized;
	}

	/**
	 * Generate a cryptographically random validation code in CERT-XXXX-XXXX-XXXX format.
	 *
	 * @return self
	 */
	public static function generate(): self
	{
		$hex = strtoupper(bin2hex(random_bytes(6)));
		$formatted = sprintf(
			'CERT-%s-%s-%s',
			substr($hex, 0, 4),
			substr($hex, 4, 4),
			substr($hex, 8, 4)
		);

		return new self($formatted);
	}

	/**
	 * Get normalized string value.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
	}

	/**
	 * Compare equality with another ValidationCode.
	 *
	 * @param ValidationCode $other Other validation code
	 * @return bool
	 */
	public function equals(ValidationCode $other): bool
	{
		return $this->value === $other->get_value();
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
