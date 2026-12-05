<?php

namespace tests\unit\usecases\identity;

use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\usecases\identity\ListAuthProviderSettingsUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAuthProviderSettingRepository;

/**
 * Test suite for ListAuthProviderSettingsUseCase.
 */
class ListAuthProviderSettingsUseCaseTest extends TestCase
{
	private MockAuthProviderSettingRepository $auth_provider_repository;
	private ListAuthProviderSettingsUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->auth_provider_repository = new MockAuthProviderSettingRepository();
		$this->use_case = new ListAuthProviderSettingsUseCase($this->auth_provider_repository);
	}

	/**
	 * Test listing all providers exposes masked has_secret flag and development flag without plaintext secrets.
	 *
	 * @return void
	 */
	public function test_lists_settings_with_masked_secret_flags(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::PASSWORD, true));
		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::MAGIC_LINK,
			true,
			null,
			null,
			null,
			true,
			['ttl_minutes' => 25, 'allow_auto_register' => true]
		));
		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::GOOGLE,
			false,
			'google-client-id',
			'encrypted-secret-blob'
		));
		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::MICROSOFT,
			false,
			null,
			null,
			'common'
		));

		$result = $this->use_case->execute();

		$this->assertArrayHasKey('password', $result);
		$this->assertArrayHasKey('magic_link', $result);
		$this->assertArrayHasKey('google', $result);
		$this->assertArrayHasKey('microsoft', $result);

		$this->assertTrue($result['password']['is_enabled']);
		$this->assertFalse($result['password']['is_in_development']);

		$this->assertSame(25, $result['magic_link']['ttl_minutes']);
		$this->assertTrue($result['magic_link']['allow_auto_register']);

		$this->assertTrue($result['google']['has_secret']);
		$this->assertTrue($result['google']['is_in_development']);
		$this->assertSame('google-client-id', $result['google']['client_id']);
		$this->assertArrayNotHasKey('client_secret', $result['google']);
		$this->assertArrayNotHasKey('client_secret_encrypted', $result['google']);

		$this->assertFalse($result['microsoft']['has_secret']);
		$this->assertTrue($result['microsoft']['is_in_development']);
		$this->assertSame('common', $result['microsoft']['tenant_id']);
	}
}
