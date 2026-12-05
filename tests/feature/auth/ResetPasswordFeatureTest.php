<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for reset password flow (/redefinir-senha and /redefinir-senha/{token}).
 */
class ResetPasswordFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest with valid token can view the reset password form.
	 *
	 * @return void
	 */
	public function test_guest_with_valid_token_can_view_reset_password_form(): void
	{
		$email = 'reset_view_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Reset View',
			'email' => $email,
			'password' => password_hash('OldPass123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$this->haveInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+60 minutes')),
			'used_at' => null,
		]);

		$response = $this->get('redefinir-senha/' . $plain_token);

		$response->assertOk();
		$response->assertSee('Redefinir senha');
	}

	/**
	 * Test accessing reset password without token redirects with error flashdata.
	 *
	 * @return void
	 */
	public function test_missing_token_redirects_with_error(): void
	{
		$response = $this->get('redefinir-senha');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test accessing reset password with invalid token redirects with error flashdata.
	 *
	 * @return void
	 */
	public function test_invalid_token_redirects_with_error(): void
	{
		$response = $this->get('redefinir-senha/invalid-token');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test accessing reset password with expired token redirects with error flashdata.
	 *
	 * @return void
	 */
	public function test_expired_token_redirects_with_error(): void
	{
		$email = 'reset_expired_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Expirado',
			'email' => $email,
			'password' => password_hash('OldPass123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$this->haveInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('-5 minutes')),
			'used_at' => null,
		]);

		$response = $this->get('redefinir-senha/' . $plain_token);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test resetting password with strong password updates user password, marks token used, and prevents reuse.
	 *
	 * @return void
	 */
	public function test_reset_password_succeeds_and_prevents_token_reuse(): void
	{
		$email = 'reset_success_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Reset Sucesso',
			'email' => $email,
			'password' => password_hash('OldPass123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$token_id = $this->haveInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+60 minutes')),
			'used_at' => null,
		]);

		$response = $this->post('redefinir-senha/' . $plain_token, [
			'password' => 'NewStrong123!',
			'password_confirmation' => 'NewStrong123!',
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('success');

		$updated_hash = $this->grabFromDatabase('users', 'password', ['id' => $user_id]);
		$this->assertTrue(password_verify('NewStrong123!', (string) $updated_hash));

		$used_at = $this->grabFromDatabase('password_reset_tokens', 'used_at', ['id' => $token_id]);
		$this->assertNotNull($used_at);

		$reuse_response = $this->get('redefinir-senha/' . $plain_token);
		$reuse_response->assertRedirect('entrar');
		$reuse_response->assertSessionHas('error');
	}

	/**
	 * Test resetting password with weak password redirects back with error and keeps old password.
	 *
	 * @return void
	 */
	public function test_reset_password_with_weak_password_fails(): void
	{
		$email = 'reset_weak_' . time() . '@ioedu.com.br';
		$old_hash = password_hash('OldPass123!', PASSWORD_BCRYPT);
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Senha Fraca',
			'email' => $email,
			'password' => $old_hash,
			'is_active' => 1,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$token_id = $this->haveInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+60 minutes')),
			'used_at' => null,
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/redefinir-senha/' . $plain_token)
			->post('redefinir-senha/' . $plain_token, [
				'password' => 'weak',
				'password_confirmation' => 'weak',
			]);

		$response->assertRedirect('redefinir-senha/' . $plain_token);
		$response->assertSessionHas('error');

		$current_hash = $this->grabFromDatabase('users', 'password', ['id' => $user_id]);
		$this->assertEquals($old_hash, $current_hash);

		$used_at = $this->grabFromDatabase('password_reset_tokens', 'used_at', ['id' => $token_id]);
		$this->assertNull($used_at);
	}

	/**
	 * Test resetting password with mismatched confirmation fails form validation.
	 *
	 * @return void
	 */
	public function test_reset_password_with_mismatched_confirmation_fails_validation(): void
	{
		$email = 'reset_mismatch_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Confirmacao Divergente',
			'email' => $email,
			'password' => password_hash('OldPass123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$this->haveInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+60 minutes')),
			'used_at' => null,
		]);

		$response = $this->post('redefinir-senha/' . $plain_token, [
			'password' => 'NewStrong123!',
			'password_confirmation' => 'Different123!',
		]);

		$response->assertOk();
		$response->assertSee('Redefinir senha');
	}

	/**
	 * Test that posting to an expired or used token with self-referencing Referer does not redirect in a loop.
	 *
	 * @return void
	 */
	public function test_post_expired_token_with_self_referer_does_not_loop(): void
	{
		$email = 'reset_loop_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Loop',
			'email' => $email,
			'password' => password_hash('OldPass123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$this->haveInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('-5 minutes')),
			'used_at' => null,
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/redefinir-senha/' . $plain_token)
			->post('redefinir-senha/' . $plain_token, [
				'password' => 'NewStrong123!',
				'password_confirmation' => 'NewStrong123!',
			]);

		$response->assertRedirect('esqueci-minha-senha');
		$response->assertSessionHas('error');
	}

	/**
	 * Test that posting mismatched passwords to an expired token rejects token instead of rendering form.
	 *
	 * @return void
	 */
	public function test_post_mismatched_passwords_with_expired_token_redirects_instead_of_showing_form(): void
	{
		$email = 'reset_expired_post_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Expirado Post',
			'email' => $email,
			'password' => password_hash('OldPass123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$this->haveInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('-5 minutes')),
			'used_at' => null,
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/redefinir-senha/' . $plain_token)
			->post('redefinir-senha/' . $plain_token, [
				'password' => 'NewStrong123!',
				'password_confirmation' => 'Different123!',
			]);

		$response->assertRedirect('esqueci-minha-senha');
		$response->assertSessionHas('error');
	}

	/**
	 * Test that authenticated user is redirected away from reset password page.
	 *
	 * @return void
	 */
	public function test_authenticated_user_is_redirected_from_reset_password(): void
	{
		$response = $this->actingAsStudent()->get('redefinir-senha/some-token');

		$response->assertRedirect('aluno/painel');
	}
}
