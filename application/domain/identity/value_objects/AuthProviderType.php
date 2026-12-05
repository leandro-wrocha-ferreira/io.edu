<?php

namespace app\domain\identity\value_objects;

use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\AuthProvider;

/**
 * Immutable Value Object representing an authentication provider type.
 */
class AuthProviderType
{
	/**
	 * Normalized provider identifier.
	 *
	 * @var string
	 */
	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $provider Raw provider identifier
	 * @throws ValidationException When the provider identifier is not supported
	 */
	public function __construct(string $provider)
	{
		$normalized = strtolower(trim($provider));
		if (!AuthProvider::is_valid($normalized)) {
			throw new ValidationException('Invalid authentication provider');
		}

		$this->value = $normalized;
	}

	/**
	 * Get the provider slug string.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
	}

	/**
	 * Convert the provider type to string.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->value;
	}

	/**
	 * Compare equality with another AuthProviderType.
	 *
	 * @param AuthProviderType $other Other provider type
	 * @return bool
	 */
	public function equals(AuthProviderType $other): bool
	{
		return $this->value === $other->value;
	}

	/**
	 * Check whether this provider uses OAuth2/OIDC.
	 *
	 * @return bool
	 */
	public function is_oauth(): bool
	{
		return AuthProvider::is_oauth($this->value);
	}

	/**
	 * Check whether this provider is currently marked in development.
	 *
	 * @return bool
	 */
	public function is_in_development(): bool
	{
		return AuthProvider::is_in_development($this->value);
	}
}
