<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\usecases\identity\InitiateOAuthLoginUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAuthProviderSettingRepository;
use tests\unit\mocks\services\MockOAuthProviderClient;
use tests\unit\mocks\services\MockSecretEncryption;

/**
 * Test suite for InitiateOAuthLoginUseCase.
 */
class InitiateOAuthLoginUseCaseTest extends TestCase
{
	private MockAuthProviderSettingRepository $auth_provider_repository;
	private MockOAuthProviderClient $oauth_client;
	private MockSecretEncryption $secret_encryption;
	private InitiateOAuthLoginUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->auth_provider_repository = new MockAuthProviderSettingRepository();
		$this->oauth_client = new MockOAuthProviderClient();
		$this->secret_encryption = new MockSecretEncryption();

		$this->use_case = new InitiateOAuthLoginUseCase(
			$this->auth_provider_repository,
			$this->oauth_client,
			$this->secret_encryption
		);
	}

	/**
	 * Test initiating OAuth login when provider is disabled throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_disabled_oauth_provider_throws_forbidden_exception(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::GOOGLE, false));

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Authentication method is disabled');

		$this->use_case->execute(AuthProvider::GOOGLE, 'http://localhost:8080/entrar/oauth/callback/google');
	}

	/**
	 * Test initiating OAuth login for non-OAuth provider throws ValidationException.
	 *
	 * @return void
	 */
	public function test_non_oauth_provider_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid authentication provider');

		$this->use_case->execute(AuthProvider::MAGIC_LINK, 'http://localhost:8080/entrar/oauth/callback/magic_link');
	}

	/**
	 * Test initiating OAuth login when enabled generates CSRF state, PKCE verifier, and URL.
	 *
	 * @return void
	 */
	public function test_enabled_oauth_provider_returns_state_verifier_and_url(): void
	{
		$encrypted_secret = $this->secret_encryption->encrypt('google-secret-value');
		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::GOOGLE,
			true,
			'google-client-id',
			$encrypted_secret
		));

		$result = $this->use_case->execute(AuthProvider::GOOGLE, 'http://localhost:8080/entrar/oauth/callback/google');

		$this->assertSame('google', $result['provider']);
		$this->assertSame(64, strlen($result['state']));
		$this->assertNotEmpty($result['code_verifier']);
		$this->assertStringContainsString('oauth.mock.local/authorize', $result['authorization_url']);
		$this->assertSame('google-secret-value', $this->oauth_client->last_client_secret);
	}

	/**
	 * Test missing OAuth credentials throws ValidationException even when enabled in storage.
	 *
	 * @return void
	 */
	public function test_missing_oauth_credentials_throws_validation_exception(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::MICROSOFT, true));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('OAuth provider client ID and secret are required to enable this method');

		$this->use_case->execute(AuthProvider::MICROSOFT, 'http://localhost:8080/entrar/oauth/callback/microsoft');
	}
}
