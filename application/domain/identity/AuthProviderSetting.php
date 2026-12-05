<?php

namespace app\domain\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\value_objects\AuthProviderType;
use DateTime;

/**
 * Entity representing authentication provider configuration and activation state.
 */
final class AuthProviderSetting
{
	private const MIN_MAGIC_LINK_TTL = 5;
	private const MAX_MAGIC_LINK_TTL = 60;
	private const DEFAULT_MAGIC_LINK_TTL = 15;

	private ?int $id = null;
	private AuthProviderType $provider;
	private bool $is_enabled = false;
	private ?string $client_id = null;
	private ?string $client_secret_encrypted = null;
	private ?string $tenant_id = null;
	private bool $allow_auto_register = false;

	/** @var array<string, mixed> */
	private array $settings = [];

	private ?int $updated_by = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;

	/**
	 * Create an AuthProviderSetting domain entity.
	 *
	 * @param AuthProviderType|string $provider Authentication provider identifier
	 * @param bool $is_enabled Whether the provider is enabled
	 * @param string|null $client_id OAuth client ID
	 * @param string|null $client_secret_encrypted Encrypted OAuth client secret payload
	 * @param string|null $tenant_id OAuth tenant ID (Microsoft Entra ID)
	 * @param bool $allow_auto_register Whether to auto-register unknown emails as student
	 * @param array<string, mixed> $settings Additional provider settings map
	 * @param int|null $updated_by Admin user ID who last updated the setting
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Soft delete timestamp
	 * @return self
	 */
	public static function create(
		AuthProviderType|string $provider,
		bool $is_enabled = false,
		?string $client_id = null,
		?string $client_secret_encrypted = null,
		?string $tenant_id = null,
		bool $allow_auto_register = false,
		array $settings = [],
		?int $updated_by = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null
	): self
	{
		$setting = new self();
		$setting->id = $id;
		$setting->provider = $provider instanceof AuthProviderType ? $provider : new AuthProviderType($provider);
		$setting->is_enabled = $is_enabled;
		$setting->client_id = self::normalize_nullable_string($client_id);
		$setting->client_secret_encrypted = self::normalize_nullable_string($client_secret_encrypted);
		$setting->tenant_id = self::normalize_nullable_string($tenant_id);
		$setting->allow_auto_register = $allow_auto_register;
		$setting->settings = $settings;
		$setting->updated_by = $updated_by;
		$setting->created_at = $created_at ?? new DateTime();
		$setting->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$setting->deleted_at = $deleted_at;

		if ((string) $setting->provider === AuthProvider::MAGIC_LINK) {
			if (!isset($setting->settings['ttl_minutes'])) {
				$setting->settings['ttl_minutes'] = self::DEFAULT_MAGIC_LINK_TTL;
			}
			$setting->settings['allow_auto_register'] = $setting->allow_auto_register;
		}

		return $setting;
	}

	/**
	 * Enable the authentication provider after validating domain invariants.
	 *
	 * @param int|null $updated_by Admin user ID
	 * @return void
	 * @throws ForbiddenException When the provider is marked in development
	 * @throws ValidationException When OAuth provider lacks required credentials
	 */
	public function enable(?int $updated_by = null): void
	{
		if ($this->is_in_development()) {
			throw new ForbiddenException('This authentication provider is currently in development');
		}

		if ($this->provider->is_oauth() && !$this->has_oauth_credentials()) {
			throw new ValidationException('OAuth provider client ID and secret are required to enable this method');
		}

		$this->is_enabled = true;
		if ($updated_by !== null) {
			$this->updated_by = $updated_by;
		}
	}

	/**
	 * Disable the authentication provider.
	 *
	 * @param int|null $updated_by Admin user ID
	 * @return void
	 */
	public function disable(?int $updated_by = null): void
	{
		$this->is_enabled = false;
		if ($updated_by !== null) {
			$this->updated_by = $updated_by;
		}
	}

	/**
	 * Update OAuth2 credentials while optionally preserving an existing encrypted secret.
	 *
	 * @param string|null $client_id OAuth client ID
	 * @param string|null $client_secret_encrypted Newly encrypted client secret, or null
	 * @param string|null $tenant_id Optional Microsoft tenant ID
	 * @param bool $preserve_existing_secret Keep existing encrypted secret when new value is empty
	 * @param int|null $updated_by Admin user ID
	 * @return void
	 */
	public function update_oauth_credentials(
		?string $client_id,
		?string $client_secret_encrypted = null,
		?string $tenant_id = null,
		bool $preserve_existing_secret = true,
		?int $updated_by = null
	): void
	{
		$this->client_id = self::normalize_nullable_string($client_id);

		$normalized_secret = self::normalize_nullable_string($client_secret_encrypted);
		if ($normalized_secret !== null) {
			$this->client_secret_encrypted = $normalized_secret;
		} elseif (!$preserve_existing_secret) {
			$this->client_secret_encrypted = null;
		}

		$normalized_tenant = self::normalize_nullable_string($tenant_id);
		if ((string) $this->provider === AuthProvider::MICROSOFT) {
			$this->tenant_id = $normalized_tenant ?? 'common';
		} else {
			$this->tenant_id = $normalized_tenant;
		}

		if ($updated_by !== null) {
			$this->updated_by = $updated_by;
		}
	}

	/**
	 * Update magic link token TTL in minutes.
	 *
	 * @param int $ttl_minutes Token lifetime in minutes (5 to 60)
	 * @param int|null $updated_by Admin user ID
	 * @return void
	 * @throws ValidationException When TTL is outside allowed range
	 */
	public function update_magic_link_ttl(int $ttl_minutes, ?int $updated_by = null): void
	{
		if ($ttl_minutes < self::MIN_MAGIC_LINK_TTL || $ttl_minutes > self::MAX_MAGIC_LINK_TTL) {
			throw new ValidationException('Magic link TTL must be between 5 and 60 minutes');
		}

		$this->settings['ttl_minutes'] = $ttl_minutes;
		if ($updated_by !== null) {
			$this->updated_by = $updated_by;
		}
	}

	/**
	 * Configure whether unknown emails can auto-register as students on this provider.
	 *
	 * @param bool $allow Allow auto-registration
	 * @param int|null $updated_by Admin user ID
	 * @return void
	 */
	public function set_allow_auto_register(bool $allow, ?int $updated_by = null): void
	{
		$this->allow_auto_register = $allow;
		if ((string) $this->provider === AuthProvider::MAGIC_LINK) {
			$this->settings['allow_auto_register'] = $allow;
		}

		if ($updated_by !== null) {
			$this->updated_by = $updated_by;
		}
	}

	/**
	 * Check whether both OAuth client ID and encrypted secret are stored.
	 *
	 * @return bool
	 */
	public function has_oauth_credentials(): bool
	{
		return $this->client_id !== null && $this->client_secret_encrypted !== null;
	}

	/**
	 * Check whether an encrypted client secret is stored.
	 *
	 * @return bool
	 */
	public function has_secret(): bool
	{
		return $this->client_secret_encrypted !== null;
	}

	/**
	 * Check whether this provider is currently marked as in development.
	 *
	 * @return bool
	 */
	public function is_in_development(): bool
	{
		return $this->provider->is_in_development();
	}

	/**
	 * Get magic link TTL in minutes.
	 *
	 * @return int
	 */
	public function get_magic_link_ttl_minutes(): int
	{
		$ttl = isset($this->settings['ttl_minutes']) ? (int) $this->settings['ttl_minutes'] : self::DEFAULT_MAGIC_LINK_TTL;
		if ($ttl < self::MIN_MAGIC_LINK_TTL || $ttl > self::MAX_MAGIC_LINK_TTL) {
			return self::DEFAULT_MAGIC_LINK_TTL;
		}

		return $ttl;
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
	 * Get provider Value Object.
	 *
	 * @return AuthProviderType
	 */
	public function get_provider(): AuthProviderType
	{
		return $this->provider;
	}

	/**
	 * Check whether the provider is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool
	{
		return $this->is_enabled;
	}

	/**
	 * Get OAuth client ID.
	 *
	 * @return string|null
	 */
	public function get_client_id(): ?string
	{
		return $this->client_id;
	}

	/**
	 * Get encrypted OAuth client secret payload.
	 *
	 * @return string|null
	 */
	public function get_client_secret_encrypted(): ?string
	{
		return $this->client_secret_encrypted;
	}

	/**
	 * Get OAuth tenant ID.
	 *
	 * @return string|null
	 */
	public function get_tenant_id(): ?string
	{
		return $this->tenant_id;
	}

	/**
	 * Check whether auto-registration is enabled for this provider.
	 *
	 * @return bool
	 */
	public function allows_auto_register(): bool
	{
		return $this->allow_auto_register;
	}

	/**
	 * Get additional settings array.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array
	{
		return $this->settings;
	}

	/**
	 * Get JSON-encoded settings string or null when empty.
	 *
	 * @return string|null
	 */
	public function get_settings_json(): ?string
	{
		if (empty($this->settings)) {
			return null;
		}

		$encoded = json_encode($this->settings, JSON_UNESCAPED_UNICODE);
		return $encoded !== false ? $encoded : null;
	}

	/**
	 * Get last updating admin user ID.
	 *
	 * @return int|null
	 */
	public function get_updated_by(): ?int
	{
		return $this->updated_by;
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

	/**
	 * Normalize optional string values to null when empty after trimming.
	 *
	 * @param string|null $value Raw string value
	 * @return string|null
	 */
	private static function normalize_nullable_string(?string $value): ?string
	{
		if ($value === null) {
			return null;
		}

		$trimmed = trim($value);
		return $trimmed !== '' ? $trimmed : null;
	}
}
