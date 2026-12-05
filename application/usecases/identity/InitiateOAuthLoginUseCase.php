<?php

namespace app\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;
use app\domain\identity\services\OAuthProviderClientInterface;
use app\domain\identity\services\SecretEncryptionInterface;
use app\domain\identity\value_objects\AuthProviderType;

/**
 * Use case for initiating an OAuth 2.0 / OIDC login redirect with CSRF state and PKCE.
 */
class InitiateOAuthLoginUseCase
{
	private AuthProviderSettingRepositoryInterface $auth_provider_repository;
	private OAuthProviderClientInterface $oauth_client;
	private SecretEncryptionInterface $secret_encryption;

	/**
	 * Constructor.
	 *
	 * @param AuthProviderSettingRepositoryInterface $auth_provider_repository Auth provider settings repository
	 * @param OAuthProviderClientInterface $oauth_client OAuth2 provider client
	 * @param SecretEncryptionInterface $secret_encryption Secret decryption service
	 */
	public function __construct(
		AuthProviderSettingRepositoryInterface $auth_provider_repository,
		OAuthProviderClientInterface $oauth_client,
		SecretEncryptionInterface $secret_encryption
	)
	{
		$this->auth_provider_repository = $auth_provider_repository;
		$this->oauth_client = $oauth_client;
		$this->secret_encryption = $secret_encryption;
	}

	/**
	 * Generate state, PKCE code verifier, and authorization URL for the provider.
	 *
	 * @param string $provider OAuth provider slug ('google' or 'microsoft')
	 * @param string $redirect_uri Callback URI registered with provider
	 * @return array{authorization_url: string, state: string, code_verifier: string, provider: string}
	 * @throws ValidationException When provider is invalid or missing credentials
	 * @throws ForbiddenException When authentication method is disabled
	 */
	public function execute(string $provider, string $redirect_uri): array
	{
		$provider_type = new AuthProviderType($provider);
		if (!$provider_type->is_oauth()) {
			throw new ValidationException('Invalid authentication provider');
		}

		$provider_slug = (string) $provider_type;
		$setting = $this->auth_provider_repository->find_by_provider($provider_slug);
		if ($setting === null || !$setting->is_enabled()) {
			throw new ForbiddenException('Authentication method is disabled');
		}

		if (!$setting->has_oauth_credentials()) {
			throw new ValidationException('OAuth provider client ID and secret are required to enable this method');
		}

		$client_secret = $this->secret_encryption->decrypt((string) $setting->get_client_secret_encrypted());
		$state = bin2hex(random_bytes(32));
		$code_verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

		$authorization_url = $this->oauth_client->build_authorization_url(
			$setting,
			$client_secret,
			$redirect_uri,
			$state,
			$code_verifier
		);

		return [
			'authorization_url' => $authorization_url,
			'state' => $state,
			'code_verifier' => $code_verifier,
			'provider' => $provider_slug,
		];
	}
}
