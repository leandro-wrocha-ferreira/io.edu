<?php

namespace tests\feature\admin\users;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for user creation in admin panel.
 */
class CreateFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/usuarios/novo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access create user form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_create_user(): void
	{
		$response = $this->actingAsStudent()->get('admin/usuarios/novo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view create user form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_create_user_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/usuarios/novo');

		$response->assertOk();
		$response->assertSee('Novo Usuário');
	}

	/**
	 * Test validation failure when name is missing.
	 *
	 * @return void
	 */
	public function test_create_user_fails_when_name_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/usuarios/novo', [
			'name' => '',
			'email' => 'teste@ioedu.com.br',
			'password' => 'secret123',
		]);

		$response->assertOk();
		$response->assertSee('Novo Usuário');
	}

	/**
	 * Test validation failure when name is shorter than 3 characters.
	 *
	 * @return void
	 */
	public function test_create_user_fails_when_name_is_too_short(): void
	{
		$response = $this->actingAsAdmin()->post('admin/usuarios/novo', [
			'name' => 'Jo',
			'email' => 'teste@ioedu.com.br',
			'password' => 'secret123',
		]);

		$response->assertOk();
		$response->assertSee('Novo Usuário');
	}

	/**
	 * Test validation failure when email is missing.
	 *
	 * @return void
	 */
	public function test_create_user_fails_when_email_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/usuarios/novo', [
			'name' => 'Nome Valido',
			'email' => '',
			'password' => 'secret123',
		]);

		$response->assertOk();
		$response->assertSee('Novo Usuário');
	}

	/**
	 * Test validation failure when email format is invalid.
	 *
	 * @return void
	 */
	public function test_create_user_fails_with_invalid_email_format(): void
	{
		$response = $this->actingAsAdmin()->post('admin/usuarios/novo', [
			'name' => 'Nome Valido',
			'email' => 'email-invalido',
			'password' => 'secret123',
		]);

		$response->assertOk();
		$response->assertSee('Novo Usuário');
	}

	/**
	 * Test validation failure when password is missing.
	 *
	 * @return void
	 */
	public function test_create_user_fails_when_password_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/usuarios/novo', [
			'name' => 'Nome Valido',
			'email' => 'teste_valido@ioedu.com.br',
			'password' => '',
		]);

		$response->assertOk();
		$response->assertSee('Novo Usuário');
	}

	/**
	 * Test validation failure when password is shorter than 6 characters.
	 *
	 * @return void
	 */
	public function test_create_user_fails_when_password_is_too_short(): void
	{
		$response = $this->actingAsAdmin()->post('admin/usuarios/novo', [
			'name' => 'Nome Valido',
			'email' => 'teste_valido@ioedu.com.br',
			'password' => '12345',
		]);

		$response->assertOk();
		$response->assertSee('Novo Usuário');
	}

	/**
	 * Test creation failure when email is already registered.
	 *
	 * @return void
	 */
	public function test_create_user_fails_when_email_already_exists(): void
	{
		$existing_email = 'existente_' . time() . '@ioedu.com.br';
		$this->haveInDatabase('users', [
			'name' => 'Usuario Existente',
			'email' => $existing_email,
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/usuarios/novo', [
			'name' => 'Novo Usuario Com Email Duplicado',
			'email' => $existing_email,
			'password' => 'secret123',
		]);

		$response->assertRedirect('admin/painel');
	}

	/**
	 * Test that admin can create a user successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_create_user_successfully(): void
	{
		$email = 'novo_user_' . time() . '@ioedu.com.br';
		$name = 'Usuario Teste ' . time();
		$role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);

		$response = $this->actingAsAdmin()->post('admin/usuarios/novo', [
			'name' => $name,
			'email' => $email,
			'password' => 'segredo123',
			'role_ids' => [$role_id],
		]);

		$response->assertRedirect('admin/usuarios');
		$this->seeInDatabase('users', ['email' => $email, 'name' => $name]);
	}
}
