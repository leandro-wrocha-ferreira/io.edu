<?php

namespace app\domain\identity\repositories;

use app\domain\identity\AuthProviderSetting;

/**
 * Repository interface for AuthProviderSetting persistence.
 */
interface AuthProviderSettingRepositoryInterface
{
	/**
	 * List all authentication provider settings.
	 *
	 * @return array<AuthProviderSetting>
	 */
	public function find_all(): array;

	/**
	 * Find a provider setting by provider slug.
	 *
	 * @param string $provider Provider slug
	 * @return AuthProviderSetting|null
	 */
	public function find_by_provider(string $provider): ?AuthProviderSetting;

	/**
	 * List all currently enabled authentication provider settings.
	 *
	 * @return array<AuthProviderSetting>
	 */
	public function find_enabled_providers(): array;

	/**
	 * Persist (insert or update) an authentication provider setting.
	 *
	 * @param AuthProviderSetting $setting Setting entity to persist
	 * @return AuthProviderSetting
	 */
	public function save(AuthProviderSetting $setting): AuthProviderSetting;
}
