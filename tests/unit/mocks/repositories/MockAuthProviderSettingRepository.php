<?php

namespace tests\unit\mocks\repositories;

use app\domain\identity\AuthProviderSetting;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;

/**
 * In-memory mock repository for AuthProviderSetting Use Cases testing.
 */
class MockAuthProviderSettingRepository implements AuthProviderSettingRepositoryInterface
{
	/** @var array<string, AuthProviderSetting> */
	private array $settings = [];

	/** @var int */
	private int $next_id = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_all(): array
	{
		return array_values($this->settings);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider(string $provider): ?AuthProviderSetting
	{
		$key = strtolower(trim($provider));
		return $this->settings[$key] ?? null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_enabled_providers(): array
	{
		return array_values(array_filter(
			$this->settings,
			static fn(AuthProviderSetting $setting): bool => $setting->is_enabled() && $setting->get_deleted_at() === null
		));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(AuthProviderSetting $setting): AuthProviderSetting
	{
		$provider_key = (string) $setting->get_provider();
		$existing = $this->settings[$provider_key] ?? null;
		$resolved_id = $setting->get_id() ?? ($existing !== null ? $existing->get_id() : $this->next_id++);

		$persisted = AuthProviderSetting::create(
			$setting->get_provider(),
			$setting->is_enabled(),
			$setting->get_client_id(),
			$setting->get_client_secret_encrypted(),
			$setting->get_tenant_id(),
			$setting->allows_auto_register(),
			$setting->get_settings(),
			$setting->get_updated_by(),
			$resolved_id,
			$setting->get_created_at(),
			$setting->get_updated_at(),
			$setting->get_deleted_at()
		);

		$this->settings[$provider_key] = $persisted;

		return $persisted;
	}
}
