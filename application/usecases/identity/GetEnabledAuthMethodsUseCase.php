<?php

namespace app\usecases\identity;

use app\domain\identity\constants\AuthProvider;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;

/**
 * Use case returning a boolean map of authentication methods currently enabled for login.
 */
class GetEnabledAuthMethodsUseCase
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
	 * Return enabled state for each supported authentication method.
	 *
	 * @return array{password: bool, google: bool, microsoft: bool, magic_link: bool}
	 */
	public function execute(): array
	{
		$methods = [
			AuthProvider::PASSWORD => false,
			AuthProvider::GOOGLE => false,
			AuthProvider::MICROSOFT => false,
			AuthProvider::MAGIC_LINK => false,
		];

		$enabled_settings = $this->auth_provider_repository->find_enabled_providers();
		foreach ($enabled_settings as $setting) {
			$provider_slug = (string) $setting->get_provider();
			if (array_key_exists($provider_slug, $methods)) {
				$methods[$provider_slug] = true;
			}
		}

		return $methods;
	}
}
