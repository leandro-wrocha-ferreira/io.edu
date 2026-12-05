<?php

namespace tests\unit\mocks\services;

use app\domain\exceptions\AppException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\services\OAuthProviderClientInterface;
use app\domain\identity\value_objects\AuthProviderType;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\OAuthUserProfile;

/**
 * Shared mock OAuth2/OIDC provider client for unit and feature tests.
 */
class MockOAuthProviderClient implements OAuthProviderClientInterface
{
	public ?OAuthUserProfile $next_profile = null;
	public ?AppException $exception_to_throw = null;
	public ?string $last_provider = null;
	public ?string $last_client_secret = null;
	public ?string $last_redirect_uri = null;
	public ?string $last_state = null;
	public ?string $last_code = null;
	public ?string $last_code_verifier = null;

	/**
	 * {@inheritDoc}
	 */
	public function build_authorization_url(
		AuthProviderSetting $setting,
		string $client_secret,
		string $redirect_uri,
		string $state,
		string $code_verifier
	): string
	{
		if ($this->exception_to_throw !== null) {
			throw $this->exception_to_throw;
		}

		$this->last_provider = (string) $setting->get_provider();
		$this->last_client_secret = $client_secret;
		$this->last_redirect_uri = $redirect_uri;
		$this->last_state = $state;
		$this->last_code_verifier = $code_verifier;

		return 'https://oauth.mock.local/authorize?' . http_build_query([
			'provider' => $this->last_provider,
			'client_id' => (string) $setting->get_client_id(),
			'redirect_uri' => $redirect_uri,
			'state' => $state,
		]);
	}

	/**
	 * {@inheritDoc}
	 */
	public function fetch_user_profile(
		AuthProviderSetting $setting,
		string $client_secret,
		string $redirect_uri,
		string $code,
		string $code_verifier
	): OAuthUserProfile
	{
		if ($this->exception_to_throw !== null) {
			throw $this->exception_to_throw;
		}

		$this->last_provider = (string) $setting->get_provider();
		$this->last_client_secret = $client_secret;
		$this->last_redirect_uri = $redirect_uri;
		$this->last_code = $code;
		$this->last_code_verifier = $code_verifier;

		if ($this->next_profile !== null) {
			return $this->next_profile;
		}

		return new OAuthUserProfile(
			new AuthProviderType($this->last_provider),
			'mock-subject-123',
			new Email('oauth.user@example.com'),
			'OAuth Mock User',
			true
		);
	}
}
