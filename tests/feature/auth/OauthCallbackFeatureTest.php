<?php

namespace tests\feature\auth;

use app\domain\identity\constants\AuthProvider;
use app\domain\identity\value_objects\AuthProviderType;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\OAuthUserProfile;
use tests\feature\FeatureTestCase;
use tests\feature\support\CI3State;
use tests\unit\mocks\services\MockOAuthProviderClient;

/**
 * Feature tests for OAuth2 callback handling (/entrar/oauth/callback/{provider}).
 */
class OauthCallbackFeatureTest extends FeatureTestCase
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
	 * Test callback is blocked when provider is disabled by default.
	 *
	 * @return void
	 */
	public function test_callback_fails_when_provider_is_disabled(): void
	{
		$response = $this->get('entrar/oauth/callback/google?code=abc&state=xyz');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test callback rejects invalid CSRF state.
	 *
	 * @return void
	 */
	public function test_callback_rejects_invalid_state(): void
	{
		$encryption = new \Credential_encryption_library();
		$this->db->where('provider', 'google')->update('auth_provider_settings', [
			'is_enabled' => 1,
			'client_id' => 'google-client-test',
			'client_secret_encrypted' => $encryption->encrypt('google-secret-test'),
		]);

		CI3State::$mocks['library']['oauth_client_library'] = new MockOAuthProviderClient();

		$response = $this->withSession([
			'oauth_state' => 'expected-state-123',
			'oauth_code_verifier' => 'verifier-123',
			'oauth_provider' => 'google',
		])->get('entrar/oauth/callback/google?code=auth-code&state=tampered-state');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test callback rejects provider error query parameter.
	 *
	 * @return void
	 */
	public function test_callback_rejects_provider_error_param(): void
	{
		$response = $this->withSession([
			'oauth_state' => 'expected-state-123',
			'oauth_code_verifier' => 'verifier-123',
			'oauth_provider' => 'microsoft',
		])->get('entrar/oauth/callback/microsoft?error=access_denied');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test callback auto-registers new student and links social identity when enabled.
	 *
	 * @return void
	 */
	public function test_callback_auto_registers_student_and_creates_social_identity(): void
	{
		$encryption = new \Credential_encryption_library();
		$this->db->where('provider', 'google')->update('auth_provider_settings', [
			'is_enabled' => 1,
			'client_id' => 'google-client-test',
			'client_secret_encrypted' => $encryption->encrypt('google-secret-test'),
			'allow_auto_register' => 1,
		]);

		$oauth_email = 'oauth_new_' . time() . '@gmail.com';
		$mock_client = new MockOAuthProviderClient();
		$mock_client->next_profile = new OAuthUserProfile(
			new AuthProviderType(AuthProvider::GOOGLE),
			'google-sub-' . time(),
			new Email($oauth_email),
			'Aluno Google',
			true
		);
		CI3State::$mocks['library']['oauth_client_library'] = $mock_client;

		$response = $this->withSession([
			'oauth_state' => 'valid-state-xyz',
			'oauth_code_verifier' => 'valid-verifier-xyz',
			'oauth_provider' => 'google',
		])->get('entrar/oauth/callback/google?code=auth-code-ok&state=valid-state-xyz');

		$response->assertRedirect('aluno/painel');
		$response->assertSessionHas('logged_in', true);
		$response->assertSessionHas('user_role', 'student');

		$this->seeInDatabase('users', [
			'email' => $oauth_email,
			'password' => null,
			'is_active' => 1,
		]);

		$this->seeInDatabase('user_social_identities', [
			'provider' => 'google',
			'provider_email' => $oauth_email,
		]);
	}

	/**
	 * Test callback redirects multi-role user to role selection (IOEDU-0009).
	 *
	 * @return void
	 */
	public function test_callback_redirects_multi_role_user_to_select_role(): void
	{
		$encryption = new \Credential_encryption_library();
		$this->db->where('provider', 'microsoft')->update('auth_provider_settings', [
			'is_enabled' => 1,
			'client_id' => 'ms-client-test',
			'client_secret_encrypted' => $encryption->encrypt('ms-secret-test'),
			'tenant_id' => 'common',
		]);

		$email = 'oauth_multi_' . time() . '@outlook.com';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Multi Outlook',
			'email' => $email,
			'password' => null,
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
		]);

		$admin_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'admin']);
		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$this->haveInDatabase('user_roles', ['user_id' => $user_id, 'role_id' => $admin_role_id]);
		$this->haveInDatabase('user_roles', ['user_id' => $user_id, 'role_id' => $student_role_id]);

		$mock_client = new MockOAuthProviderClient();
		$mock_client->next_profile = new OAuthUserProfile(
			new AuthProviderType(AuthProvider::MICROSOFT),
			'ms-oid-' . time(),
			new Email($email),
			'Multi Outlook',
			true
		);
		CI3State::$mocks['library']['oauth_client_library'] = $mock_client;

		$response = $this->withSession([
			'oauth_state' => 'ms-state-1',
			'oauth_code_verifier' => 'ms-verifier-1',
			'oauth_provider' => 'microsoft',
		])->get('entrar/oauth/callback/microsoft?code=ms-code&state=ms-state-1');

		$response->assertRedirect('entrar/selecionar-perfil');
		$response->assertSessionMissing('logged_in');
		$response->assertSessionHas('pending_role_selection', true);
		$response->assertSessionHas('pending_user_id', $user_id);
	}
}
