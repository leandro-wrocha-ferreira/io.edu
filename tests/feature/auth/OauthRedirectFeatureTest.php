<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;
use tests\feature\support\CI3State;
use tests\unit\mocks\services\MockOAuthProviderClient;

/**
 * Feature tests for OAuth2 initiation redirect (/entrar/oauth/{provider}).
 */
class OauthRedirectFeatureTest extends FeatureTestCase
{
	/**
	 * Clean up mocked libraries after each test.
	 *
	 * @return void
	 */
	protected function tearDown(): void
	{
		CI3State::$mocks = [];
		parent::tearDown();
	}

	/**
	 * Test Google OAuth redirect is blocked when provider is disabled by default.
	 *
	 * @return void
	 */
	public function test_google_oauth_redirect_is_blocked_when_disabled(): void
	{
		$response = $this->get('entrar/oauth/google');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test Microsoft OAuth redirect is blocked when provider is disabled by default.
	 *
	 * @return void
	 */
	public function test_microsoft_oauth_redirect_is_blocked_when_disabled(): void
	{
		$response = $this->get('entrar/oauth/microsoft');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test unsupported OAuth provider redirects to login with error flashdata.
	 *
	 * @return void
	 */
	public function test_unsupported_oauth_provider_redirects_with_error(): void
	{
		$response = $this->get('entrar/oauth/facebook');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test enabled OAuth provider stores state/PKCE in session and redirects externally.
	 *
	 * @return void
	 */
	public function test_enabled_oauth_provider_sets_session_state_and_redirects(): void
	{
		$encryption = new \Credential_encryption_library();
		$this->db->where('provider', 'google')->update('auth_provider_settings', [
			'is_enabled' => 1,
			'client_id' => 'google-client-test',
			'client_secret_encrypted' => $encryption->encrypt('google-secret-test'),
		]);

		CI3State::$mocks['library']['oauth_client_library'] = new MockOAuthProviderClient();

		$response = $this->get('entrar/oauth/google');

		$response->assertRedirect('https://oauth.mock.local/authorize');
		$response->assertSessionHas('oauth_provider', 'google');
		$response->assertSessionHas('oauth_state');
		$response->assertSessionHas('oauth_code_verifier');
	}
}
