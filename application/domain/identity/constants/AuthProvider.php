<?php

namespace app\domain\identity\constants;

/**
 * Constants representing supported authentication provider identifiers.
 */
final class AuthProvider
{
	public const PASSWORD = 'password';
	public const GOOGLE = 'google';
	public const MICROSOFT = 'microsoft';
	public const MAGIC_LINK = 'magic_link';

	public const OAUTH_PROVIDERS = [
		self::GOOGLE,
		self::MICROSOFT,
	];

	public const IN_DEVELOPMENT = [
		self::GOOGLE,
		self::MICROSOFT,
	];

	public const ALL = [
		self::PASSWORD,
		self::GOOGLE,
		self::MICROSOFT,
		self::MAGIC_LINK,
	];

	/**
	 * Check whether the given string is a supported authentication provider.
	 *
	 * @param string $provider Provider slug
	 * @return bool
	 */
	public static function is_valid(string $provider): bool
	{
		return in_array($provider, self::ALL, true);
	}

	/**
	 * Check whether the given provider is an OAuth2/OIDC provider.
	 *
	 * @param string $provider Provider slug
	 * @return bool
	 */
	public static function is_oauth(string $provider): bool
	{
		return in_array($provider, self::OAUTH_PROVIDERS, true);
	}

	/**
	 * Check whether the given provider is marked as currently in development.
	 *
	 * @param string $provider Provider slug
	 * @return bool
	 */
	public static function is_in_development(string $provider): bool
	{
		return in_array($provider, self::IN_DEVELOPMENT, true);
	}
}
