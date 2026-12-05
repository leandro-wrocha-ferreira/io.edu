<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for authenticated role switching flow (entrar/trocar-perfil).
 */
class SwitchRoleFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest accessing switch_role redirects to login.
	 *
	 * @return void
	 */
	public function test_guest_accessing_switch_role_redirects_to_login(): void
	{
		$response = $this->post('entrar/trocar-perfil', [
			'role_slug' => 'admin',
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that authenticated multi-role user can switch active role context.
	 *
	 * @return void
	 */
	public function test_authenticated_multi_role_user_can_switch_role(): void
	{
		$email = 'switch_role_' . time() . '@ioedu.com.br';
		$raw_password = 'PasswordSwitch123!';

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuário Troca',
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

		$this->post('entrar', [
			'email' => $email,
			'password' => $raw_password,
		]);
		$this->post('entrar/selecionar-perfil', [
			'role_slug' => 'admin',
		]);

		$switch_to_student = $this->post('entrar/trocar-perfil', [
			'role_slug' => 'student',
		]);

		$switch_to_student->assertRedirect('aluno/painel');
		$switch_to_student->assertSessionHas('user_role', 'student');
		$switch_to_student->assertSessionHas('is_admin', false);

		$switch_to_admin = $this->post('entrar/trocar-perfil', [
			'role_slug' => 'admin',
		]);

		$switch_to_admin->assertRedirect('admin/painel');
		$switch_to_admin->assertSessionHas('user_role', 'admin');
		$switch_to_admin->assertSessionHas('is_admin', true);
	}

	/**
	 * Test that switching to an unassigned role is blocked and keeps current role.
	 *
	 * @return void
	 */
	public function test_switching_to_unassigned_role_is_forbidden(): void
	{
		$response = $this->actingAsStudent()
			->withHeader('Referer', 'http://localhost:8080/aluno/painel')
			->post('entrar/trocar-perfil', [
				'role_slug' => 'admin',
			]);

		$response->assertRedirect('aluno/painel');
		$response->assertSessionHas('user_role', 'student');
	}
}
