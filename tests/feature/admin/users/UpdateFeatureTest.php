<?php

namespace tests\feature\admin\users;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for user update in admin panel.
 */
class UpdateFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/usuarios/editar/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access edit user form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_update_user(): void
	{
		$response = $this->actingAsStudent()->get('admin/usuarios/editar/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin cannot edit their own user on this screen.
	 *
	 * @return void
	 */
	public function test_admin_cannot_edit_own_user(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);

		$response = $this->actingAsAdmin()->get('admin/usuarios/editar/' . $admin_id);

		$response->assertRedirect('admin/painel');
	}

	/**
	 * Test that admin can view edit user form for another user.
	 *
	 * @return void
	 */
	public function test_admin_can_view_edit_user_form(): void
	{
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuario Para Editar',
			'email' => 'editar_' . time() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/usuarios/editar/' . $user_id);

		$response->assertOk();
		$response->assertSee('Editar Usuário');
	}

	/**
	 * Test validation failure when name is empty on update.
	 *
	 * @return void
	 */
	public function test_update_user_fails_when_name_is_missing(): void
	{
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuario Validacao',
			'email' => 'valida_' . time() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/usuarios/editar/' . $user_id, [
			'name' => '',
			'email' => 'valida_ok@ioedu.com.br',
		]);

		$response->assertOk();
		$response->assertSee('Editar Usuário');
	}

	/**
	 * Test validation failure when email is invalid on update.
	 *
	 * @return void
	 */
	public function test_update_user_fails_when_email_is_invalid(): void
	{
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Usuario Validacao Email',
			'email' => 'valida_email_' . time() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/usuarios/editar/' . $user_id, [
			'name' => 'Nome Valido',
			'email' => 'formato-invalido',
		]);

		$response->assertOk();
		$response->assertSee('Editar Usuário');
	}

	/**
	 * Test that admin can update user successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_update_user_successfully(): void
	{
		$user_id = $this->haveInDatabase('users', [
			'name' => 'Nome Antigo',
			'email' => 'antigo_' . time() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$new_name = 'Nome Atualizado ' . time();
		$new_email = 'novo_email_' . time() . '@ioedu.com.br';

		$response = $this->actingAsAdmin()->post('admin/usuarios/editar/' . $user_id, [
			'name' => $new_name,
			'email' => $new_email,
		]);

		$response->assertRedirect('admin/usuarios');
		$this->seeInDatabase('users', ['id' => $user_id, 'name' => $new_name, 'email' => $new_email]);
	}
}
