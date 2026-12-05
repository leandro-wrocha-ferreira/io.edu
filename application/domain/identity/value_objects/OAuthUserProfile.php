<?php

namespace app\domain\identity\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Immutable Value Object representing an authenticated OAuth2/OIDC user profile.
 */
class OAuthUserProfile
{
	private AuthProviderType $provider;
	private string $provider_user_id;
	private Email $email;
	private string $name;
	private bool $email_verified;

	/**
	 * Constructor.
	 *
	 * @param AuthProviderType $provider OAuth provider type
	 * @param string $provider_user_id External subject/user identifier
	 * @param Email $email User email address
	 * @param string $name Display name
	 * @param bool $email_verified Whether the provider verified the email address
	 * @throws ValidationException When required profile identifiers are invalid
	 */
	public function __construct(
		AuthProviderType $provider,
		string $provider_user_id,
		Email $email,
		string $name,
		bool $email_verified
	)
	{
		if (!$provider->is_oauth()) {
			throw new ValidationException('Invalid authentication provider');
		}

		$clean_subject = trim($provider_user_id);
		if ($clean_subject === '') {
			throw new ValidationException('OAuth provider user identifier cannot be empty');
		}

		$clean_name = trim($name);
		if ($clean_name === '') {
			$email_parts = explode('@', (string) $email);
			$clean_name = $email_parts[0] ?: 'Usuário';
		}

		$this->provider = $provider;
		$this->provider_user_id = $clean_subject;
		$this->email = $email;
		$this->name = $clean_name;
		$this->email_verified = $email_verified;
	}

	/**
	 * Get the OAuth provider type.
	 *
	 * @return AuthProviderType
	 */
	public function get_provider(): AuthProviderType
	{
		return $this->provider;
	}

	/**
	 * Get the external provider user identifier.
	 *
	 * @return string
	 */
	public function get_provider_user_id(): string
	{
		return $this->provider_user_id;
	}

	/**
	 * Get the user email Value Object.
	 *
	 * @return Email
	 */
	public function get_email(): Email
	{
		return $this->email;
	}

	/**
	 * Get the user display name.
	 *
	 * @return string
	 */
	public function get_name(): string
	{
		return $this->name;
	}

	/**
	 * Check whether the email was verified by the OAuth provider.
	 *
	 * @return bool
	 */
	public function is_email_verified(): bool
	{
		return $this->email_verified;
	}

	/**
	 * String representation returning provider and subject identifier.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return (string) $this->provider . ':' . $this->provider_user_id;
	}
}
