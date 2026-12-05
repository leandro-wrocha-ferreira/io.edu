<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for multi-role context selection flow (entrar/selecionar-perfil).
 */
class SelectRoleFeatureTest extends FeatureTestCase
{
	/**
	 * Test that accessing select_role without pending or active session redirects to login.
	 *
	 * @return void
	 */
	public function test_guest_without_pending_session_redirects_to_login(): void
	{
		$response = $this->get('entrar/selecionar-perfil');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that multi-role user can view and select a role context.
	 *
	 * @return void
	 */
	public function test_multi_role_user_can_select_role_and_authenticate(): void
	{
		$email = 'select_role_' . time() . '@ioedu.com.br';
		$raw_password = 'PasswordSelect123!';

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuário Seleção',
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

		$login_response = $this->post('entrar', [
			'email' => $email,
			'password' => $raw_password,
		]);
		$login_response->assertRedirect('entrar/selecionar-perfil');

		$page_response = $this->get('entrar/selecionar-perfil');
		$page_response->assertOk();
		$page_response->assertSee('Selecionar Perfil');

		$select_response = $this->post('entrar/selecionar-perfil', [
			'role_slug' => 'student',
		]);

		$select_response->assertRedirect('aluno/painel');
		$select_response->assertSessionHas('logged_in', true);
		$select_response->assertSessionHas('user_role', 'student');
		$select_response->assertSessionMissing('pending_role_selection');
	}
}
