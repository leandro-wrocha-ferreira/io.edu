<?php

namespace tests\feature\auth;

use app\infrastructure\queue\jobs\SendTransactionalEmailJob;
use tests\feature\FeatureTestCase;

/**
 * Feature tests for forgot password flow (/esqueci-minha-senha).
 */
class ForgotPasswordFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest can view the forgot password form.
	 *
	 * @return void
	 */
	public function test_guest_can_view_forgot_password_form(): void
	{
		$response = $this->get('esqueci-minha-senha');

		$response->assertOk();
		$response->assertSee('Esqueceu sua senha?');
	}

	/**
	 * Test validation failure with invalid email format.
	 *
	 * @return void
	 */
	public function test_forgot_password_fails_with_invalid_email_format(): void
	{
		$response = $this->post('esqueci-minha-senha', [
			'email' => 'not-an-email',
		]);

		$response->assertOk();
		$response->assertSee('Esqueceu sua senha?');
	}

	/**
	 * Test requesting password reset for active registered user creates token and enqueues email job.
	 *
	 * @return void
	 */
	public function test_forgot_password_for_active_user_creates_token_and_enqueues_email(): void
	{
		$email = 'forgot_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Esqueci Senha',
			'email' => $email,
			'password' => password_hash('OldPass123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$response = $this->post('esqueci-minha-senha', [
			'email' => $email,
		]);

		$response->assertRedirect('esqueci-minha-senha');
		$response->assertSessionHas('success');

		$this->seeInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
			'used_at' => null,
		]);

		$this->seeInDatabase('jobs', [
			'queue' => 'high',
			'job_class' => SendTransactionalEmailJob::class,
		]);
	}

	/**
	 * Test requesting password reset for non-existent email returns neutral success without enqueuing job.
	 *
	 * @return void
	 */
	public function test_forgot_password_for_non_existent_email_returns_neutral_success(): void
	{
		$response = $this->post('esqueci-minha-senha', [
			'email' => 'unknown.' . time() . '@ioedu.com.br',
		]);

		$response->assertRedirect('esqueci-minha-senha');
		$response->assertSessionHas('success');

		$this->dontSeeInDatabase('jobs', [
			'job_class' => SendTransactionalEmailJob::class,
		]);
	}

	/**
	 * Test requesting password reset for inactive user returns neutral success without enqueuing job.
	 *
	 * @return void
	 */
	public function test_forgot_password_for_inactive_user_returns_neutral_success_without_job(): void
	{
		$email = 'inactive_forgot_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Inativo',
			'email' => $email,
			'password' => password_hash('OldPass123!', PASSWORD_BCRYPT),
			'is_active' => 0,
		]);

		$response = $this->post('esqueci-minha-senha', [
			'email' => $email,
		]);

		$response->assertRedirect('esqueci-minha-senha');
		$response->assertSessionHas('success');

		$this->dontSeeInDatabase('password_reset_tokens', [
			'user_id' => $user_id,
		]);
		$this->dontSeeInDatabase('jobs', [
			'job_class' => SendTransactionalEmailJob::class,
		]);
	}

	/**
	 * Test that authenticated user is redirected away from forgot password page.
	 *
	 * @return void
	 */
	public function test_authenticated_user_is_redirected_from_forgot_password(): void
	{
		$response = $this->actingAsStudent()->get('esqueci-minha-senha');

		$response->assertRedirect('aluno/painel');
	}
}
