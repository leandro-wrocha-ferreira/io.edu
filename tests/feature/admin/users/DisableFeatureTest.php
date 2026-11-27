<?php

namespace tests\feature\admin\users;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for user deactivation / disable route.
 */
class DisableFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/usuarios/desativar/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot disable users and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_disable_user(): void
	{
		$response = $this->actingAsStudent()->get('admin/usuarios/desativar/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin cannot disable their own account.
	 *
	 * @return void
	 */
	public function test_admin_cannot_disable_own_account(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);

		$response = $this->actingAsAdmin()->get('admin/usuarios/desativar/' . $admin_id);

		$response->assertRedirect('admin/painel');
	}

	/**
	 * Test that admin can disable an active user successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_disable_user_successfully(): void
	{
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuario Ativo',
			'email' => 'ativo_' . time() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/usuarios/desativar/' . $user_id);

		$response->assertRedirect('admin/usuarios');
		$this->seeInDatabase('users', ['id' => $user_id, 'is_active' => 0]);
	}
}
