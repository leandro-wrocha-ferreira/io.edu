<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for magic link token verification flow (/entrar/link-magico/{token}).
 */
class VerifyMagicLinkFeatureTest extends FeatureTestCase
{
	/**
	 * Test invalid token redirects to login with error flashdata.
	 *
	 * @return void
	 */
	public function test_invalid_token_redirects_with_error(): void
	{
		$response = $this->get('entrar/link-magico/nonexistent-token-123');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test expired token redirects to login with error flashdata.
	 *
	 * @return void
	 */
	public function test_expired_token_redirects_with_error(): void
	{
		$email = 'magic_expired_' . time() . '@ioedu.com.br';
		$plain_token = bin2hex(random_bytes(32));

		$this->haveInDatabase('magic_link_tokens', [
			'email' => $email,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('-5 minutes')),
		]);

		$response = $this->get('entrar/link-magico/' . $plain_token);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test single-role user logs in directly via magic link and token cannot be reused.
	 *
	 * @return void
	 */
	public function test_single_role_user_authenticates_and_token_cannot_be_reused(): void
	{
		$email = 'magic_student_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Estudante Magic',
			'email' => $email,
			'password' => null,
			'is_active' => 1,
			'email_verified_at' => null,
		]);

		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $student_role_id,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$token_id = $this->haveInDatabase('magic_link_tokens', [
			'email' => $email,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
		]);

		$response = $this->get('entrar/link-magico/' . $plain_token);

		$response->assertRedirect('aluno/painel');
		$response->assertSessionHas('logged_in', true);
		$response->assertSessionHas('user_id', $user_id);
		$response->assertSessionHas('user_role', 'student');

		$used_at = $this->grabFromDatabase('magic_link_tokens', 'used_at', ['id' => $token_id]);
		$this->assertNotNull($used_at);

		$verified_at = $this->grabFromDatabase('users', 'email_verified_at', ['id' => $user_id]);
		$this->assertNotNull($verified_at);

		$this->connector->setSession([]);
		$reuse_response = $this->get('entrar/link-magico/' . $plain_token);
		$reuse_response->assertRedirect('entrar');
		$reuse_response->assertSessionHas('error');
		$reuse_response->assertSessionMissing('logged_in');
	}

	/**
	 * Test multi-role user authenticating via magic link is redirected to role selection (IOEDU-0009).
	 *
	 * @return void
	 */
	public function test_multi_role_user_redirects_to_role_selection(): void
	{
		$email = 'magic_multi_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Multi Magic',
			'email' => $email,
			'password' => null,
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
		]);

		$admin_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'admin']);
		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$this->haveInDatabase('user_roles', ['user_id' => $user_id, 'role_id' => $admin_role_id]);
		$this->haveInDatabase('user_roles', ['user_id' => $user_id, 'role_id' => $student_role_id]);

		$plain_token = bin2hex(random_bytes(32));
		$this->haveInDatabase('magic_link_tokens', [
			'email' => $email,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
		]);

		$response = $this->get('entrar/link-magico/' . $plain_token);

		$response->assertRedirect('entrar/selecionar-perfil');
		$response->assertSessionMissing('logged_in');
		$response->assertSessionHas('pending_role_selection', true);
		$response->assertSessionHas('pending_user_id', $user_id);
	}

	/**
	 * Test magic link auto-registers a passwordless student when allow_auto_register is enabled.
	 *
	 * @return void
	 */
	public function test_magic_link_auto_registers_new_student_when_enabled(): void
	{
		$this->db->where('provider', 'magic_link')->update('auth_provider_settings', [
			'allow_auto_register' => 1,
			'settings_json' => json_encode(['ttl_minutes' => 15, 'allow_auto_register' => true]),
		]);

		$email = 'autoreg_' . time() . '@ioedu.com.br';
		$plain_token = bin2hex(random_bytes(32));

		$this->haveInDatabase('magic_link_tokens', [
			'email' => $email,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
		]);

		$response = $this->get('entrar/link-magico/' . $plain_token);

		$response->assertRedirect('aluno/painel');
		$response->assertSessionHas('logged_in', true);
		$response->assertSessionHas('user_role', 'student');

		$this->seeInDatabase('users', [
			'email' => $email,
			'password' => null,
			'is_active' => 1,
		]);
	}
}
