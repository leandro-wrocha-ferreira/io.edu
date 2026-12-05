<?php

namespace tests\feature\auth;

use app\infrastructure\queue\jobs\SendTransactionalEmailJob;
use tests\feature\FeatureTestCase;

/**
 * Feature tests for public student registration flow (/cadastrar).
 */
class RegisterFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest can view the public registration form.
	 *
	 * @return void
	 */
	public function test_guest_can_view_register_form(): void
	{
		$response = $this->get('cadastrar');

		$response->assertOk();
		$response->assertSee('Criar conta gratuita');
	}

	/**
	 * Test that authenticated student is redirected away from registration page.
	 *
	 * @return void
	 */
	public function test_authenticated_user_is_redirected_from_register(): void
	{
		$response = $this->actingAsStudent()->get('cadastrar');

		$response->assertRedirect('aluno/painel');
	}

	/**
	 * Test validation failure when required fields are missing.
	 *
	 * @return void
	 */
	public function test_register_fails_when_fields_are_missing(): void
	{
		$response = $this->post('cadastrar', [
			'name' => '',
			'email' => '',
			'password' => '',
			'password_confirm' => '',
		]);

		$response->assertOk();
		$response->assertSee('Criar conta gratuita');
	}

	/**
	 * Test validation failure when password confirmation does not match.
	 *
	 * @return void
	 */
	public function test_register_fails_when_password_confirmation_mismatches(): void
	{
		$response = $this->post('cadastrar', [
			'name' => 'Aluno Teste',
			'email' => 'aluno.mismatch.' . time() . '@ioedu.com.br',
			'password' => 'Secret123!',
			'password_confirm' => 'Different123!',
		]);

		$response->assertOk();
		$response->assertSee('Criar conta gratuita');
	}

	/**
	 * Test registration failure when email is already in use.
	 *
	 * @return void
	 */
	public function test_register_fails_when_email_is_duplicate(): void
	{
		$email = 'duplicate_' . time() . '@ioedu.com.br';
		$this->haveInDatabase('users', [
			'name' => 'Existente',
			'email' => $email,
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/cadastrar')->post('cadastrar', [
			'name' => 'Novo Aluno',
			'email' => $email,
			'password' => 'Secret123!',
			'password_confirm' => 'Secret123!',
		]);

		$response->assertRedirect('cadastrar');
		$response->assertSessionHas('error');
	}

	/**
	 * Test successful student registration creates unverified user, token, and high-queue email job.
	 *
	 * @return void
	 */
	public function test_student_can_register_successfully_and_enqueue_verification_email(): void
	{
		$email = 'novo.aluno.' . time() . '@ioedu.com.br';

		$response = $this->post('cadastrar', [
			'name' => 'Novo Aluno',
			'email' => $email,
			'password' => 'Secret123!',
			'password_confirm' => 'Secret123!',
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('success');

		$this->seeInDatabase('users', [
			'email' => $email,
			'is_active' => 1,
			'email_verified_at' => null,
		]);

		$user_id = (int) $this->grabFromDatabase('users', 'id', ['email' => $email]);
		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);

		$this->seeInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $student_role_id,
		]);

		$this->seeInDatabase('user_email_verifications', [
			'user_id' => $user_id,
			'used_at' => null,
		]);

		$this->seeInDatabase('jobs', [
			'queue' => 'high',
			'job_class' => SendTransactionalEmailJob::class,
		]);
	}

	/**
	 * Test validation failure when name is shorter than 3 characters.
	 *
	 * @return void
	 */
	public function test_register_fails_when_name_is_too_short(): void
	{
		$email = 'short.name.' . time() . '@ioedu.com.br';

		$response = $this->post('cadastrar', [
			'name' => 'Ab',
			'email' => $email,
			'password' => 'Secret123!',
			'password_confirm' => 'Secret123!',
		]);

		$response->assertOk();
		$response->assertSee('Criar conta gratuita');
		$this->dontSeeInDatabase('users', ['email' => $email]);
	}

	/**
	 * Test validation failure when password is shorter than 8 characters.
	 *
	 * @return void
	 */
	public function test_register_fails_when_password_is_too_short(): void
	{
		$email = 'short.pass.' . time() . '@ioedu.com.br';

		$response = $this->post('cadastrar', [
			'name' => 'Aluno Senha Curta',
			'email' => $email,
			'password' => '1234567',
			'password_confirm' => '1234567',
		]);

		$response->assertOk();
		$response->assertSee('Criar conta gratuita');
		$this->dontSeeInDatabase('users', ['email' => $email]);
	}

	/**
	 * Test validation failure when email format is invalid.
	 *
	 * @return void
	 */
	public function test_register_fails_when_email_format_is_invalid(): void
	{
		$response = $this->post('cadastrar', [
			'name' => 'Aluno Email Invalido',
			'email' => 'not-a-valid-email',
			'password' => 'Secret123!',
			'password_confirm' => 'Secret123!',
		]);

		$response->assertOk();
		$response->assertSee('Criar conta gratuita');
		$this->dontSeeInDatabase('users', ['email' => 'not-a-valid-email']);
	}

	/**
	 * Test that role escalation fields in POST payload are ignored and only student role is assigned.
	 *
	 * @return void
	 */
	public function test_register_ignores_role_escalation_fields_in_post(): void
	{
		$email = 'escalation.' . time() . '@ioedu.com.br';

		$response = $this->post('cadastrar', [
			'name' => 'Aluno Tentativa Admin',
			'email' => $email,
			'password' => 'Secret123!',
			'password_confirm' => 'Secret123!',
			'role' => 'admin',
			'role_slug' => 'admin',
			'role_id' => 1,
			'roles' => [1],
			'is_admin' => 1,
		]);

		$response->assertRedirect('entrar');

		$user_id = (int) $this->grabFromDatabase('users', 'id', ['email' => $email]);
		$admin_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'admin']);
		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);

		$this->seeInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $student_role_id,
		]);
		$this->dontSeeInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $admin_role_id,
		]);
	}

	/**
	 * Test that external HTTP_REFERER is rejected to prevent Open Redirect on auth errors.
	 *
	 * @return void
	 */
	public function test_register_ignores_external_referer_on_error_redirect(): void
	{
		$email = 'openredirect_' . time() . '@ioedu.com.br';
		$this->haveInDatabase('users', [
			'name' => 'Existente',
			'email' => $email,
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->withHeader('Referer', 'https://evil.com/phishing')->post('cadastrar', [
			'name' => 'Novo Aluno',
			'email' => $email,
			'password' => 'Secret123!',
			'password_confirm' => 'Secret123!',
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionHas('error');
	}
}
