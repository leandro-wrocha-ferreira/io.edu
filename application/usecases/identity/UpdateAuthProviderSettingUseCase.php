<?php

namespace app\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;
use app\domain\identity\services\SecretEncryptionInterface;
use app\domain\identity\value_objects\AuthProviderType;

/**
 * Use case for updating an authentication provider setting from the admin panel.
 */
class UpdateAuthProviderSettingUseCase
{
	private AuthProviderSettingRepositoryInterface $auth_provider_repository;
	private SecretEncryptionInterface $secret_encryption;

	/**
	 * Constructor.
	 *
	 * @param AuthProviderSettingRepositoryInterface $auth_provider_repository Auth provider settings repository
	 * @param SecretEncryptionInterface $secret_encryption Symmetric credential encryption service
	 */
	public function __construct(
		AuthProviderSettingRepositoryInterface $auth_provider_repository,
		SecretEncryptionInterface $secret_encryption
	)
	{
		$this->auth_provider_repository = $auth_provider_repository;
		$this->secret_encryption = $secret_encryption;
	}

	/**
	 * Update configuration for a single authentication provider.
	 *
	 * @param string $provider Provider slug
	 * @param bool $is_enabled Desired activation state
	 * @param string|null $client_id OAuth client ID
	 * @param string|null $client_secret Plaintext OAuth client secret (blank preserves existing)
	 * @param string|null $tenant_id Microsoft Entra tenant ID
	 * @param bool $allow_auto_register Whether to auto-register unknown emails
	 * @param int $ttl_minutes Magic link TTL in minutes (5-60)
	 * @param int|null $updated_by Admin user ID performing the update
	 * @return AuthProviderSetting Persisted setting entity
	 * @throws ValidationException When validation rules fail
	 * @throws ForbiddenException When trying to enable a provider currently in development
	 */
	public function execute(
		string $provider,
		bool $is_enabled,
		?string $client_id = null,
		?string $client_secret = null,
		?string $tenant_id = null,
		bool $allow_auto_register = false,
		int $ttl_minutes = 15,
		?int $updated_by = null
	): AuthProviderSetting
	{
		$provider_type = new AuthProviderType($provider);
		$provider_slug = (string) $provider_type;

		if ($is_enabled && $provider_type->is_in_development()) {
			throw new ForbiddenException('This authentication provider is currently in development');
		}

		$setting = $this->auth_provider_repository->find_by_provider($provider_slug);
		if ($setting === null) {
			$setting = AuthProviderSetting::create($provider_type);
		}

		if (!$is_enabled) {
			$enabled_providers = $this->auth_provider_repository->find_enabled_providers();
			$other_enabled = array_filter(
				$enabled_providers,
				static fn(AuthProviderSetting $item): bool => (string) $item->get_provider() !== $provider_slug
			);

			if (empty($other_enabled)) {
				throw new ValidationException('At least one authentication method must remain enabled');
			}
		}

		if ($provider_type->is_oauth()) {
			$encrypted_secret = null;
			if ($client_secret !== null && trim($client_secret) !== '') {
				$encrypted_secret = $this->secret_encryption->encrypt(trim($client_secret));
			}

			$setting->update_oauth_credentials($client_id, $encrypted_secret, $tenant_id, true, $updated_by);
			$setting->set_allow_auto_register($allow_auto_register, $updated_by);
		} elseif ($provider_slug === AuthProvider::MAGIC_LINK) {
			$setting->update_magic_link_ttl($ttl_minutes, $updated_by);
			$setting->set_allow_auto_register($allow_auto_register, $updated_by);
		} else {
			$setting->set_allow_auto_register(false, $updated_by);
		}

		if ($is_enabled) {
			$setting->enable($updated_by);
		} else {
			$setting->disable($updated_by);
		}

		return $this->auth_provider_repository->save($setting);
	}
}
