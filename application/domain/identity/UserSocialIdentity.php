<?php

namespace app\domain\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\value_objects\AuthProviderType;
use app\domain\identity\value_objects\Email;
use DateTime;

/**
 * Entity representing a linked OAuth2/OIDC external identity for a user.
 */
final class UserSocialIdentity
{
	private ?int $id = null;
	private int $user_id;
	private AuthProviderType $provider;
	private string $provider_user_id;
	private Email $provider_email;
	private ?DateTime $last_login_at = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;

	/**
	 * Create a UserSocialIdentity entity.
	 *
	 * @param int $user_id Internal user ID
	 * @param AuthProviderType|string $provider OAuth provider type
	 * @param string $provider_user_id External subject identifier
	 * @param Email $provider_email Verified email reported by provider
	 * @param DateTime|null $last_login_at Last login timestamp
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Soft delete timestamp
	 * @return self
	 * @throws ValidationException When provider is not OAuth or subject is empty
	 */
	public static function create(
		int $user_id,
		AuthProviderType|string $provider,
		string $provider_user_id,
		Email $provider_email,
		?DateTime $last_login_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null
	): self
	{
		$provider_type = $provider instanceof AuthProviderType ? $provider : new AuthProviderType($provider);
		if (!$provider_type->is_oauth()) {
			throw new ValidationException('Invalid authentication provider');
		}

		$clean_subject = trim($provider_user_id);
		if ($clean_subject === '') {
			throw new ValidationException('OAuth provider user identifier cannot be empty');
		}

		$identity = new self();
		$identity->id = $id;
		$identity->user_id = $user_id;
		$identity->provider = $provider_type;
		$identity->provider_user_id = $clean_subject;
		$identity->provider_email = $provider_email;
		$identity->last_login_at = $last_login_at;
		$identity->created_at = $created_at ?? new DateTime();
		$identity->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$identity->deleted_at = $deleted_at;

		return $identity;
	}

	/**
	 * Record a successful login timestamp and refresh provider email if changed.
	 *
	 * @param DateTime|null $logged_at Login timestamp (defaults to now)
	 * @param Email|null $provider_email Optional updated provider email
	 * @return void
	 */
	public function record_login(?DateTime $logged_at = null, ?Email $provider_email = null): void
	{
		$this->last_login_at = $logged_at ?? new DateTime();
		if ($provider_email !== null) {
			$this->provider_email = $provider_email;
		}
	}

	/**
	 * Get record ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get internal user ID.
	 *
	 * @return int
	 */
	public function get_user_id(): int
	{
		return $this->user_id;
	}

	/**
	 * Get provider Value Object.
	 *
	 * @return AuthProviderType
	 */
	public function get_provider(): AuthProviderType
	{
		return $this->provider;
	}

	/**
	 * Get external provider subject identifier.
	 *
	 * @return string
	 */
	public function get_provider_user_id(): string
	{
		return $this->provider_user_id;
	}

	/**
	 * Get provider email Value Object.
	 *
	 * @return Email
	 */
	public function get_provider_email(): Email
	{
		return $this->provider_email;
	}

	/**
	 * Get last login timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_last_login_at(): ?DateTime
	{
		return $this->last_login_at;
	}

	/**
	 * Get creation timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	/**
	 * Get update timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}

	/**
	 * Get soft delete timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}
}
