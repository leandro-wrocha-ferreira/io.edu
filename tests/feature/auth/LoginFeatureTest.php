<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for user login authentication flow.
 */
class LoginFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest can view the login form.
	 *
	 * @return void
	 */
	public function test_guest_can_view_login_form(): void
	{
		$response = $this->get('entrar');

		$response->assertOk();
		$response->assertSee('Entrar');
	}

	/**
	 * Test validation failure when email is empty.
	 *
	 * @return void
	 */
	public function test_login_fails_when_email_is_missing(): void
	{
		$response = $this->post('entrar', [
			'email' => '',
			'password' => 'password123',
		]);

		$response->assertOk();
		$response->assertSee('Entrar');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test validation failure when email format is invalid.
	 *
	 * @return void
	 */
	public function test_login_fails_with_invalid_email_format(): void
	{
		$response = $this->post('entrar', [
			'email' => 'not-an-email',
			'password' => 'password123',
		]);

		$response->assertOk();
		$response->assertSee('Entrar');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test validation failure when password is empty.
	 *
	 * @return void
	 */
	public function test_login_fails_when_password_is_missing(): void
	{
		$response = $this->post('entrar', [
			'email' => 'admin@ioedu.com.br',
			'password' => '',
		]);

		$response->assertOk();
		$response->assertSee('Entrar');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test login failure with non-existent user.
	 *
	 * @return void
	 */
	public function test_login_fails_with_non_existent_user(): void
	{
		$response = $this->withHeader('Referer', 'http://localhost:8080/entrar')->post('entrar', [
			'email' => 'inexistente@ioedu.com.br',
			'password' => 'qualquersenha123',
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test login failure with wrong password.
	 *
	 * @return void
	 */
	public function test_login_fails_with_wrong_password(): void
	{
		$response = $this->withHeader('Referer', 'http://localhost:8080/entrar')->post('entrar', [
			'email' => 'admin@ioedu.com.br',
			'password' => 'senha_errada_total',
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test login failure when user account is inactive.
	 *
	 * @return void
	 */
	public function test_login_fails_when_account_is_inactive(): void
	{
		$email = 'inativo_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuário Inativo',
			'email' => $email,
			'password' => password_hash('senha123', PASSWORD_BCRYPT),
			'is_active' => 0,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/entrar')->post('entrar', [
			'email' => $email,
			'password' => 'senha123',
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test successful login of admin user.
	 *
	 * @return void
	 */
	public function test_admin_can_login_successfully(): void
	{
		$email = 'adm_login_' . time() . '@ioedu.com.br';
		$raw_password = 'PasswordAdmin123!';

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Admin Para Login',
			'email' => $email,
			'password' => password_hash($raw_password, PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$admin_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'admin']);
		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $admin_role_id,
		]);

		$response = $this->post('entrar', [
			'email' => $email,
			'password' => $raw_password,
		]);

		$response->assertRedirect('admin/painel');
		$response->assertSessionHas('logged_in', true);
		$response->assertSessionHas('user_id', $user_id);
		$response->assertSessionHas('user_role', 'admin');
	}

	/**
	 * Test successful login of student user.
	 *
	 * @return void
	 */
	public function test_student_can_login_successfully(): void
	{
		$email = 'student_login_' . time() . '@ioedu.com.br';
		$raw_password = 'PasswordStudent123!';

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Estudante Para Login',
			'email' => $email,
			'password' => password_hash($raw_password, PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $student_role_id,
		]);

		$response = $this->post('entrar', [
			'email' => $email,
			'password' => $raw_password,
		]);

		$response->assertRedirect('aluno/painel');
		$response->assertSessionHas('logged_in', true);
		$response->assertSessionHas('user_id', $user_id);
		$response->assertSessionHas('user_role', 'student');
	}

	/**
	 * Test that a user without any assigned role is blocked at login.
	 *
	 * @return void
	 */
	public function test_user_without_role_is_blocked_on_login(): void
	{
		$email = 'norole_' . time() . '@ioedu.com.br';
		$raw_password = 'PasswordNoRole123!';

		$this->haveInDatabase('users', [
			'name' => 'Usuário Sem Perfil',
			'email' => $email,
			'password' => password_hash($raw_password, PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/entrar')->post('entrar', [
			'email' => $email,
			'password' => $raw_password,
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test that a user with multiple roles is redirected to context selection.
	 *
	 * @return void
	 */
	public function test_multi_role_user_is_redirected_to_role_selection(): void
	{
		$email = 'multirole_' . time() . '@ioedu.com.br';
		$raw_password = 'PasswordMulti123!';

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuário Multi Perfil',
			'email' => $email,
			'password' => password_hash($raw_password, PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$admin_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'admin']);
		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);

		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $admin_role_id,
		]);
		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $student_role_id,
		]);

		$response = $this->post('entrar', [
			'email' => $email,
			'password' => $raw_password,
		]);

		$response->assertRedirect('entrar/selecionar-perfil');
		$response->assertSessionMissing('logged_in');
		$response->assertSessionHas('pending_role_selection', true);
		$response->assertSessionHas('pending_user_id', $user_id);
	}

	/**
	 * Test that login is blocked when user email is not verified.
	 *
	 * @return void
	 */
	public function test_login_fails_when_email_is_not_verified(): void
	{
		$email = 'unverified_' . time() . '@ioedu.com.br';
		$raw_password = 'PasswordUnverified123!';

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuário Não Verificado',
			'email' => $email,
			'password' => password_hash($raw_password, PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => null,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $student_role_id,
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/entrar')->post('entrar', [
			'email' => $email,
			'password' => $raw_password,
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionMissing('logged_in');
		$response->assertSessionHas('error');
	}

	/**
	 * Test login view renders active magic link button and hides disabled Google and Microsoft buttons.
	 *
	 * @return void
	 */
	public function test_login_form_renders_magic_link_and_hides_disabled_oauth_buttons(): void
	{
		$response = $this->get('entrar');

		$response->assertOk();
		$response->assertSee('entrar/link-magico');
		$response->assertSee('Entrar com Link Mágico');
		$response->assertDontSee('btn-oauth-google');
		$response->assertDontSee('btn-oauth-microsoft');
	}

	/**
	 * Test password login fails cleanly when passwordless user tries to sign in with password.
	 *
	 * @return void
	 */
	public function test_passwordless_user_cannot_login_with_password(): void
	{
		$email = 'passwordless_' . time() . '@ioedu.com.br';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuário Sem Senha',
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

		$response = $this->withHeader('Referer', 'http://localhost:8080/entrar')->post('entrar', [
			'email' => $email,
			'password' => 'QualquerSenha123!',
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionMissing('logged_in');
		$response->assertSessionHas('error');
	}

	/**
	 * Test password login is blocked when password authentication method is disabled.
	 *
	 * @return void
	 */
	public function test_password_login_is_blocked_when_password_method_is_disabled(): void
	{
		$this->db->where('provider', 'password')->update('auth_provider_settings', ['is_enabled' => 0]);

		$email = 'pwd_disabled_' . time() . '@ioedu.com.br';
		$raw_password = 'PasswordAdmin123!';
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Admin Teste',
			'email' => $email,
			'password' => password_hash($raw_password, PASSWORD_BCRYPT),
			'is_active' => 1,
			'email_verified_at' => date('Y-m-d H:i:s'),
		]);

		$admin_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'admin']);
		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $admin_role_id,
		]);

		$response = $this->withHeader('Referer', 'http://localhost:8080/entrar')->post('entrar', [
			'email' => $email,
			'password' => $raw_password,
		]);

		$response->assertRedirect('entrar');
		$response->assertSessionMissing('logged_in');
		$response->assertSessionHas('error');
	}
}
