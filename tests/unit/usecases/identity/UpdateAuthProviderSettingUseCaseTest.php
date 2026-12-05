<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\usecases\identity\UpdateAuthProviderSettingUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAuthProviderSettingRepository;
use tests\unit\mocks\services\MockSecretEncryption;

/**
 * Test suite for UpdateAuthProviderSettingUseCase.
 */
class UpdateAuthProviderSettingUseCaseTest extends TestCase
{
	private MockAuthProviderSettingRepository $auth_provider_repository;
	private MockSecretEncryption $secret_encryption;
	private UpdateAuthProviderSettingUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->auth_provider_repository = new MockAuthProviderSettingRepository();
		$this->secret_encryption = new MockSecretEncryption();

		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::PASSWORD, true));
		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::MAGIC_LINK,
			true,
			null,
			null,
			null,
			false,
			['ttl_minutes' => 15, 'allow_auto_register' => false]
		));
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::GOOGLE, false));
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::MICROSOFT, false, null, null, 'common'));

		$this->use_case = new UpdateAuthProviderSettingUseCase(
			$this->auth_provider_repository,
			$this->secret_encryption
		);
	}

	/**
	 * Test updating magic link TTL and auto register settings successfully.
	 *
	 * @return void
	 */
	public function test_update_magic_link_settings_successfully(): void
	{
		$updated = $this->use_case->execute(AuthProvider::MAGIC_LINK, true, null, null, null, true, 30, 1);

		$this->assertTrue($updated->is_enabled());
		$this->assertSame(30, $updated->get_magic_link_ttl_minutes());
		$this->assertTrue($updated->allows_auto_register());
		$this->assertSame(1, $updated->get_updated_by());
	}

	/**
	 * Test disabling magic link succeeds when password remains enabled.
	 *
	 * @return void
	 */
	public function test_disable_magic_link_when_password_is_enabled(): void
	{
		$updated = $this->use_case->execute(AuthProvider::MAGIC_LINK, false, null, null, null, false, 15, 1);

		$this->assertFalse($updated->is_enabled());
	}

	/**
	 * Test disabling the last active authentication method throws ValidationException.
	 *
	 * @return void
	 */
	public function test_disable_last_enabled_method_throws_validation_exception(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::MAGIC_LINK, false));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('At least one authentication method must remain enabled');

		$this->use_case->execute(AuthProvider::PASSWORD, false, null, null, null, false, 15, 1);
	}

	/**
	 * Test enabling Google throws ForbiddenException because it is in development.
	 *
	 * @return void
	 */
	public function test_enable_google_in_development_throws_forbidden_exception(): void
	{
		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('This authentication provider is currently in development');

		$this->use_case->execute(AuthProvider::GOOGLE, true, 'google-id', 'google-secret');
	}

	/**
	 * Test enabling Microsoft throws ForbiddenException because it is in development.
	 *
	 * @return void
	 */
	public function test_enable_microsoft_in_development_throws_forbidden_exception(): void
	{
		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('This authentication provider is currently in development');

		$this->use_case->execute(AuthProvider::MICROSOFT, true, 'ms-id', 'ms-secret', 'common');
	}

	/**
	 * Test saving encrypted OAuth credentials while disabled and preserving secret on blank update.
	 *
	 * @return void
	 */
	public function test_save_oauth_credentials_encrypted_and_preserve_when_blank(): void
	{
		$saved = $this->use_case->execute(AuthProvider::GOOGLE, false, 'client-abc', 'super-secret-123', null, true, 15, 1);

		$this->assertFalse($saved->is_enabled());
		$this->assertSame('client-abc', $saved->get_client_id());
		$this->assertTrue($saved->has_secret());
		$this->assertNotSame('super-secret-123', $saved->get_client_secret_encrypted());
		$this->assertSame('super-secret-123', $this->secret_encryption->decrypt((string) $saved->get_client_secret_encrypted()));

		$updated = $this->use_case->execute(AuthProvider::GOOGLE, false, 'client-xyz', '', null, false, 15, 2);

		$this->assertSame('client-xyz', $updated->get_client_id());
		$this->assertSame('super-secret-123', $this->secret_encryption->decrypt((string) $updated->get_client_secret_encrypted()));
		$this->assertFalse($updated->allows_auto_register());
	}

	/**
	 * Test invalid magic link TTL throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_magic_link_ttl_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Magic link TTL must be between 5 and 60 minutes');

		$this->use_case->execute(AuthProvider::MAGIC_LINK, true, null, null, null, false, 90, 1);
	}

	/**
	 * Test invalid provider identifier throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_provider_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid authentication provider');

		$this->use_case->execute('github', false);
	}
}
