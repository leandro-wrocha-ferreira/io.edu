<?php

namespace app\usecases\identity;

use app\domain\identity\AuthProviderSetting;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;

/**
 * Use case for listing authentication provider settings with masked secret indicators.
 */
class ListAuthProviderSettingsUseCase
{
	private AuthProviderSettingRepositoryInterface $auth_provider_repository;

	/**
	 * Constructor.
	 *
	 * @param AuthProviderSettingRepositoryInterface $auth_provider_repository Auth provider settings repository
	 */
	public function __construct(AuthProviderSettingRepositoryInterface $auth_provider_repository)
	{
		$this->auth_provider_repository = $auth_provider_repository;
	}

	/**
	 * List all configured authentication provider settings without exposing plain secrets.
	 *
	 * @return array<string, array{setting: AuthProviderSetting, provider: string, is_enabled: bool, is_in_development: bool, client_id: ?string, has_secret: bool, tenant_id: ?string, allow_auto_register: bool, ttl_minutes: int}>
	 */
	public function execute(): array
	{
		$settings = $this->auth_provider_repository->find_all();
		$result = [];

		foreach ($settings as $setting) {
			$provider_slug = (string) $setting->get_provider();
			$result[$provider_slug] = [
				'setting' => $setting,
				'provider' => $provider_slug,
				'is_enabled' => $setting->is_enabled(),
				'is_in_development' => $setting->is_in_development(),
				'client_id' => $setting->get_client_id(),
				'has_secret' => $setting->has_secret(),
				'tenant_id' => $setting->get_tenant_id(),
				'allow_auto_register' => $setting->allows_auto_register(),
				'ttl_minutes' => $setting->get_magic_link_ttl_minutes(),
			];
		}

		return $result;
	}
}
