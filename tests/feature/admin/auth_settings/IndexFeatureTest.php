<?php

namespace tests\feature\admin\auth_settings;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin auth settings view (/admin/configuracoes-autenticacao).
 */
class IndexFeatureTest extends FeatureTestCase
{
	/**
	 * Test guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/configuracoes-autenticacao');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test student receives 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_student_receives_403(): void
	{
		$response = $this->actingAsStudent()->get('admin/configuracoes-autenticacao');

		$response->assertStatus(403);
	}

	/**
	 * Test non-admin user without auth_settings.view permission receives 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_manager_without_view_permission_receives_403(): void
	{
		$now = date('Y-m-d H:i:s');
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Operador Sem Auth',
			'slug' => 'operador_sem_auth_' . uniqid(),
			'description' => 'Role without auth settings permission',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Operador Teste',
			'email' => 'operador_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $user_id, 'role_id' => $role_id]);

		$response = $this->actingAs([
			'user_id' => $user_id,
			'user_name' => 'Operador Teste',
			'user_email' => 'operador@ioedu.com.br',
			'user_role' => 'operador_sem_auth',
			'is_admin' => false,
			'logged_in' => true,
		])->get('admin/configuracoes-autenticacao');

		$response->assertStatus(403);
	}

	/**
	 * Test admin can view auth settings page with active password/magic_link and in-development OAuth badges.
	 *
	 * @return void
	 */
	public function test_admin_can_view_auth_settings_page(): void
	{
		$response = $this->actingAsAdmin()->get('admin/configuracoes-autenticacao');

		$response->assertOk();
		$response->assertSee('Configurações de Autenticação');
		$response->assertSee('E-mail e Senha');
		$response->assertSee('Link Mágico');
		$response->assertSee('Google (OAuth 2.0 / OIDC)');
		$response->assertSee('Outlook / Microsoft (Entra ID)');
		$response->assertSee('Recurso em Desenvolvimento');
		$response->assertSee('entrar/oauth/callback/google');
		$response->assertSee('entrar/oauth/callback/microsoft');
	}
}
