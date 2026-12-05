<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for email confirmation endpoint (/confirmar-email/{token}).
 */
class ConfirmEmailFeatureTest extends FeatureTestCase
{
	/**
	 * Test that a valid token verifies the user's email and marks token as used.
	 *
	 * @return void
	 */
	public function test_valid_token_confirms_email_and_redirects_to_login(): void
	{
		$email = 'confirm_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Confirmar',
			'email' => $email,
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => null,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);

		$token_id = $this->haveInDatabase('user_email_verifications', [
			'user_id' => $user_id,
			'token_hash' => $token_hash,
			'expires_at' => date('Y-m-d H:i:s', strtotime('+24 hours')),
			'used_at' => null,
		]);

		$response = $this->get('confirmar-email/' . $plain_token);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('success');

		$verified_at = $this->grabFromDatabase('users', 'email_verified_at', ['id' => $user_id]);
		$used_at = $this->grabFromDatabase('user_email_verifications', 'used_at', ['id' => $token_id]);

		$this->assertNotNull($verified_at);
		$this->assertNotNull($used_at);
	}

	/**
	 * Test that an invalid token redirects to login with error flashdata.
	 *
	 * @return void
	 */
	public function test_invalid_token_redirects_with_error(): void
	{
		$response = $this->get('confirmar-email/invalid-token');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test that an expired token does not verify the user.
	 *
	 * @return void
	 */
	public function test_expired_token_does_not_verify_user(): void
	{
		$email = 'expired_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Expirado',
			'email' => $email,
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => null,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$this->haveInDatabase('user_email_verifications', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('-1 hour')),
			'used_at' => null,
		]);

		$response = $this->get('confirmar-email/' . $plain_token);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');

		$verified_at = $this->grabFromDatabase('users', 'email_verified_at', ['id' => $user_id]);
		$this->assertNull($verified_at);
	}

	/**
	 * Test that an already-used token does not verify the user and redirects with error.
	 *
	 * @return void
	 */
	public function test_used_token_does_not_verify_user(): void
	{
		$email = 'used_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Token Usado',
			'email' => $email,
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => null,
		]);

		$plain_token = bin2hex(random_bytes(32));
		$this->haveInDatabase('user_email_verifications', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', $plain_token),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+24 hours')),
			'used_at' => date('Y-m-d H:i:s', strtotime('-10 minutes')),
		]);

		$response = $this->get('confirmar-email/' . $plain_token);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');

		$verified_at = $this->grabFromDatabase('users', 'email_verified_at', ['id' => $user_id]);
		$this->assertNull($verified_at);
	}
}
