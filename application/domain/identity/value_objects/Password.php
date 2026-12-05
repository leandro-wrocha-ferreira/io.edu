<?php

namespace app\domain\identity\value_objects;

use app\domain\exceptions\ValidationException;
use InvalidArgumentException;

/**
 * Value Object representing a user password.
 *
 * Automatically manages password hashing and verification.
 * Immutable by design.
 */
class Password
{
	/**
	 * Hashed password string.
	 *
	 * @var string
	 */
	private string $value;

	/**
	 * Constructor.
	 *
	 * Accepts either a plain-text password (which is automatically hashed)
	 * or an existing bcrypt hash.
	 *
	 * @param string $password Plain text password or existing hash
	 * @throws InvalidArgumentException If password is empty
	 */
	public function __construct(string $password)
	{
		$trimmed = trim($password);
		if ($trimmed === '') {
			throw new InvalidArgumentException("Password cannot be empty");
		}

		$info = password_get_info($trimmed);
		if ($info['algo'] !== null && $info['algo'] !== 0) {
			$this->value = $trimmed;
		} else {
			$this->value = password_hash($trimmed, PASSWORD_BCRYPT);
		}
	}

	/**
	 * Create a Password VO from an existing hash (e.g. from database).
	 *
	 * @param string $hash Hashed password
	 * @return self
	 */
	public static function from_hash(string $hash): self
	{
		return new self($hash);
	}

	/**
	 * Create a Password VO from plain text.
	 *
	 * @param string $plain_text Plain text password
	 * @return self
	 */
	public static function from_plain_text(string $plain_text): self
	{
		return new self($plain_text);
	}

	/**
	 * Validate password strength requirements.
	 *
	 * Requires at least 8 characters, 1 uppercase letter, 1 lowercase letter,
	 * 1 numeric digit, and 1 special character.
	 *
	 * @param string $plain_text Plain text password
	 * @return void
	 * @throws ValidationException When password does not meet strength requirements
	 */
	public static function validate_strength(string $plain_text): void
	{
		$has_no_edge_whitespace = $plain_text === trim($plain_text);
		$has_min_length = mb_strlen($plain_text) >= 8;
		$has_uppercase = preg_match('/[A-Z]/', $plain_text) === 1;
		$has_lowercase = preg_match('/[a-z]/', $plain_text) === 1;
		$has_digit = preg_match('/[0-9]/', $plain_text) === 1;
		$has_special = preg_match('/[^a-zA-Z0-9\s]/', $plain_text) === 1;

		if (
			!$has_no_edge_whitespace
			|| !$has_min_length
			|| !$has_uppercase
			|| !$has_lowercase
			|| !$has_digit
			|| !$has_special
		) {
			throw new ValidationException(
				'Password must be at least 8 characters long and include uppercase, lowercase, number, and special character'
			);
		}
	}

	/**
	 * Create a Password VO from plain text after enforcing strength rules.
	 *
	 * @param string $plain_text Plain text password
	 * @return self
	 * @throws ValidationException When password does not meet strength requirements
	 */
	public static function from_strong_plain_text(string $plain_text): self
	{
		self::validate_strength($plain_text);
		return new self($plain_text);
	}

	/**
	 * Verify a plain text password against this password hash.
	 *
	 * @param string $plain_text Plain text password to verify
	 * @return bool
	 */
	public function verify(string $plain_text): bool
	{
		return password_verify($plain_text, $this->value);
	}

	/**
	 * Get the hashed string representation.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
	}

	/**
	 * Convert the password to string (returns the hash).
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->value;
	}

	/**
	 * Compare equality with another Password VO.
	 *
	 * @param Password $other
	 * @return bool
	 */
	public function equals(Password $other): bool
	{
		return $this->value === (string) $other;
	}
}
