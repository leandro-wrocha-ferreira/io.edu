<?php

namespace tests\feature\auth;

use app\infrastructure\queue\jobs\SendTransactionalEmailJob;
use tests\feature\FeatureTestCase;

/**
 * Feature tests for resend email confirmation flow (/reenviar-confirmacao).
 */
class ResendConfirmationFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest can view the resend confirmation form.
	 *
	 * @return void
	 */
	public function test_guest_can_view_resend_confirmation_form(): void
	{
		$response = $this->get('reenviar-confirmacao');

		$response->assertOk();
		$response->assertSee('Reenviar confirmação');
	}

	/**
	 * Test validation failure with invalid email format.
	 *
	 * @return void
	 */
	public function test_resend_fails_with_invalid_email_format(): void
	{
		$response = $this->post('reenviar-confirmacao', [
			'email' => 'not-an-email',
		]);

		$response->assertOk();
		$response->assertSee('Reenviar confirmação');
	}

	/**
	 * Test resending confirmation invalidates old token and enqueues new email job.
	 *
	 * @return void
	 */
	public function test_resend_enqueues_new_verification_for_unverified_user(): void
	{
		$email = 'resend_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Reenvio',
			'email' => $email,
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => null,
		]);

		$old_token_id = $this->haveInDatabase('user_email_verifications', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', bin2hex(random_bytes(32))),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+24 hours')),
			'used_at' => null,
			'created_at' => date('Y-m-d H:i:s', strtotime('-120 seconds')),
		]);

		$response = $this->post('reenviar-confirmacao', [
			'email' => $email,
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('success');

		$old_used_at = $this->grabFromDatabase('user_email_verifications', 'used_at', ['id' => $old_token_id]);
		$this->assertNotNull($old_used_at);

		$this->seeInDatabase('jobs', [
			'queue' => 'high',
			'job_class' => SendTransactionalEmailJob::class,
		]);
	}

	/**
	 * Test resending for non-existent email returns neutral success without leaking account existence.
	 *
	 * @return void
	 */
	public function test_resend_for_non_existent_email_returns_neutral_success(): void
	{
		$response = $this->post('reenviar-confirmacao', [
			'email' => 'naoexiste.' . time() . '@ioedu.com.br',
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('success');
	}

	/**
	 * Test that authenticated student is redirected away from resend confirmation page.
	 *
	 * @return void
	 */
	public function test_authenticated_user_is_redirected_from_resend_confirmation(): void
	{
		$response = $this->actingAsStudent()->get('reenviar-confirmacao');

		$response->assertRedirect('aluno/painel');
	}

	/**
	 * Test resending for an already verified user returns neutral success without enqueuing a job.
	 *
	 * @return void
	 */
	public function test_resend_for_already_verified_user_returns_neutral_success_without_job(): void
	{
		$email = 'verified_resend_' . time() . '@ioedu.com.br';
		$this->haveInDatabase('users', [
			'name' => 'Aluno Verificado',
			'email' => $email,
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->post('reenviar-confirmacao', [
			'email' => $email,
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('success');

		$this->dontSeeInDatabase('jobs', [
			'job_class' => SendTransactionalEmailJob::class,
		]);
	}

	/**
	 * Test resending within the 60-second cooldown redirects back with error flashdata.
	 *
	 * @return void
	 */
	public function test_resend_within_cooldown_redirects_with_error(): void
	{
		$email = 'cooldown_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Cooldown',
			'email' => $email,
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => null,
		]);

		$this->haveInDatabase('user_email_verifications', [
			'user_id' => $user_id,
			'token_hash' => hash('sha256', bin2hex(random_bytes(32))),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+24 hours')),
			'used_at' => null,
			'created_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/reenviar-confirmacao')->post('reenviar-confirmacao', [
			'email' => $email,
		]);

		$response->assertRedirect('reenviar-confirmacao');
		$response->assertSessionHas('error');
	}
}
