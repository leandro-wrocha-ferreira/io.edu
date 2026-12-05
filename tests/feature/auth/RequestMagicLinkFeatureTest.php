<?php

namespace tests\feature\auth;

use app\infrastructure\queue\jobs\SendTransactionalEmailJob;
use tests\feature\FeatureTestCase;

/**
 * Feature tests for magic link request flow (/entrar/link-magico).
 */
class RequestMagicLinkFeatureTest extends FeatureTestCase
{
	/**
	 * Test guest can view the magic link request form when enabled.
	 *
	 * @return void
	 */
	public function test_guest_can_view_magic_link_form(): void
	{
		$response = $this->get('entrar/link-magico');

		$response->assertOk();
		$response->assertSee('Entrar com Link Mágico');
	}

	/**
	 * Test authenticated user is redirected away from magic link request form.
	 *
	 * @return void
	 */
	public function test_authenticated_user_is_redirected_from_magic_link_form(): void
	{
		$response = $this->actingAsStudent()->get('entrar/link-magico');

		$response->assertRedirect('aluno/painel');
	}

	/**
	 * Test accessing magic link route when method is disabled redirects to login with error.
	 *
	 * @return void
	 */
	public function test_magic_link_request_fails_when_method_is_disabled(): void
	{
		$this->db->where('provider', 'magic_link')->update('auth_provider_settings', ['is_enabled' => 0]);

		$response = $this->get('entrar/link-magico');

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test form validation failure for invalid email on POST.
	 *
	 * @return void
	 */
	public function test_post_invalid_email_fails_form_validation(): void
	{
		$response = $this->post('entrar/link-magico', [
			'email' => 'not-a-valid-email',
		]);

		$response->assertOk();
		$response->assertSee('Entrar com Link Mágico');
	}

	/**
	 * Test active user request stores SHA-256 token and enqueues email job.
	 *
	 * @return void
	 */
	public function test_active_user_request_stores_token_and_enqueues_email(): void
	{
		$email = 'magic_active_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Magic',
			'email' => $email,
			'password' => null,
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
		]);

		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $student_role_id,
		]);

		$response = $this->post('entrar/link-magico', [
			'email' => $email,
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('success');

		$this->seeInDatabase('magic_link_tokens', [
			'email' => $email,
			'used_at' => null,
		]);

		$this->seeInDatabase('jobs', [
			'queue' => 'high',
			'job_class' => SendTransactionalEmailJob::class,
		]);
	}

	/**
	 * Test unknown email with auto_register disabled returns neutral success without creating token or job.
	 *
	 * @return void
	 */
	public function test_unknown_email_without_auto_register_returns_neutral_success_without_job(): void
	{
		$unknown_email = 'unknown_magic_' . time() . '@ioedu.com.br';

		$response = $this->post('entrar/link-magico', [
			'email' => $unknown_email,
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('success');

		$this->dontSeeInDatabase('magic_link_tokens', [
			'email' => $unknown_email,
		]);
		$this->dontSeeInDatabase('jobs', [
			'job_class' => SendTransactionalEmailJob::class,
		]);
	}

	/**
	 * Test cooldown prevents repeated magic link requests within 60 seconds.
	 *
	 * @return void
	 */
	public function test_repeated_request_within_cooldown_sets_error_flashdata(): void
	{
		$email = 'cooldown_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Cooldown',
			'email' => $email,
			'password' => null,
			'is_active' => 1,
		]);

		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $student_role_id,
		]);

		$this->haveInDatabase('magic_link_tokens', [
			'email' => $email,
			'token_hash' => hash('sha256', bin2hex(random_bytes(32))),
			'expires_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
			'created_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/entrar/link-magico')
			->post('entrar/link-magico', [
				'email' => $email,
			]);

		$response->assertRedirect('entrar/link-magico');
		$response->assertSessionHas('error');
	}
}
