<?php

namespace tests\unit\usecases\identity;

use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\usecases\identity\GetEnabledAuthMethodsUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAuthProviderSettingRepository;

/**
 * Test suite for GetEnabledAuthMethodsUseCase.
 */
class GetEnabledAuthMethodsUseCaseTest extends TestCase
{
	private MockAuthProviderSettingRepository $auth_provider_repository;
	private GetEnabledAuthMethodsUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->auth_provider_repository = new MockAuthProviderSettingRepository();
		$this->use_case = new GetEnabledAuthMethodsUseCase($this->auth_provider_repository);
	}

	/**
	 * Test returning default enabled methods map with password and magic_link active and OAuth disabled.
	 *
	 * @return void
	 */
	public function test_returns_enabled_auth_methods_map(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::PASSWORD, true));
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::MAGIC_LINK, true));
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::GOOGLE, false));
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::MICROSOFT, false));

		$result = $this->use_case->execute();

		$this->assertSame([
			'password' => true,
			'google' => false,
			'microsoft' => false,
			'magic_link' => true,
		], $result);
	}

	/**
	 * Test returning all false when repository has no enabled providers.
	 *
	 * @return void
	 */
	public function test_returns_all_false_when_empty(): void
	{
		$result = $this->use_case->execute();

		$this->assertSame([
			'password' => false,
			'google' => false,
			'microsoft' => false,
			'magic_link' => false,
		], $result);
	}
}
