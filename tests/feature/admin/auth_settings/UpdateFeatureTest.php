<?php

namespace tests\feature\admin\auth_settings;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for updating auth settings (/admin/configuracoes-autenticacao/salvar).
 */
class UpdateFeatureTest extends FeatureTestCase
{
	/**
	 * Test guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'magic_link',
			'is_enabled' => '1',
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test student receives 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_student_receives_403(): void
	{
		$response = $this->actingAsStudent()->post('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'magic_link',
			'is_enabled' => '1',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test non-admin with only auth_settings.view cannot save settings (403 Forbidden).
	 *
	 * @return void
	 */
	public function test_user_without_edit_permission_receives_403(): void
	{
		$now = date('Y-m-d H:i:s');
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Auditor Auth',
			'slug' => 'auditor_auth_' . uniqid(),
			'description' => 'Read-only auth settings role',
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$view_perm_id = (int) $this->grabFromDatabase('permissions', 'id', ['slug' => 'auth_settings.view']);
		$this->haveInDatabase('role_permissions', ['role_id' => $role_id, 'permission_id' => $view_perm_id]);

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Auditor Auth',
			'email' => 'auditor_auth_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $user_id, 'role_id' => $role_id]);

		$response = $this->actingAs([
			'user_id' => $user_id,
			'user_name' => 'Auditor Auth',
			'user_email' => 'auditor@ioedu.com.br',
			'user_role' => 'auditor_auth',
			'is_admin' => false,
			'logged_in' => true,
		])->post('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'magic_link',
			'is_enabled' => '1',
			'ttl_minutes' => '20',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test enabling Google or Microsoft is blocked with 403 JSON because providers are in development.
	 *
	 * @return void
	 */
	public function test_enabling_in_development_providers_returns_403_and_keeps_disabled(): void
	{
		$google_response = $this->actingAsAdmin()->postJson('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'google',
			'is_enabled' => '1',
			'client_id' => 'google-id',
			'client_secret' => 'google-secret',
		]);

		$google_response->assertStatus(403);
		$this->seeInDatabase('auth_provider_settings', [
			'provider' => 'google',
			'is_enabled' => 0,
		]);

		$ms_response = $this->actingAsAdmin()->postJson('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'microsoft',
			'is_enabled' => '1',
			'client_id' => 'ms-id',
			'client_secret' => 'ms-secret',
		]);

		$ms_response->assertStatus(403);
		$this->seeInDatabase('auth_provider_settings', [
			'provider' => 'microsoft',
			'is_enabled' => 0,
		]);
	}

	/**
	 * Test disabling the last active authentication method returns 422 JSON.
	 *
	 * @return void
	 */
	public function test_disabling_last_active_method_returns_422(): void
	{
		$this->db->where('provider', 'magic_link')->update('auth_provider_settings', ['is_enabled' => 0]);

		$response = $this->actingAsAdmin()->postJson('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'password',
			'is_enabled' => '0',
		]);

		$response->assertStatus(422);
		$this->seeInDatabase('auth_provider_settings', [
			'provider' => 'password',
			'is_enabled' => 1,
		]);
	}

	/**
	 * Test updating magic link settings persists TTL and allow_auto_register.
	 *
	 * @return void
	 */
	public function test_admin_can_update_magic_link_settings(): void
	{
		$response = $this->actingAsAdmin()->post('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'magic_link',
			'is_enabled' => '1',
			'ttl_minutes' => '30',
			'allow_auto_register' => '1',
		]);

		$response->assertRedirect('admin/configuracoes-autenticacao');
		$response->assertSessionHas('success');

		$this->seeInDatabase('auth_provider_settings', [
			'provider' => 'magic_link',
			'is_enabled' => 1,
			'allow_auto_register' => 1,
		]);

		$settings_json = (string) $this->grabFromDatabase('auth_provider_settings', 'settings_json', ['provider' => 'magic_link']);
		$decoded = json_decode($settings_json, true);
		$this->assertSame(30, $decoded['ttl_minutes'] ?? null);
	}

	/**
	 * Test invalid magic link TTL outside 5..60 returns 422 JSON.
	 *
	 * @return void
	 */
	public function test_invalid_magic_link_ttl_returns_422(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'magic_link',
			'is_enabled' => '1',
			'ttl_minutes' => '2',
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test saving OAuth credentials encrypts secret, preserves secret on blank edit, and never renders plaintext.
	 *
	 * @return void
	 */
	public function test_oauth_credentials_are_encrypted_preserved_and_never_exposed(): void
	{
		$raw_secret = 'super-oauth-secret-value-999';

		$response = $this->actingAsAdmin()->post('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'google',
			'client_id' => 'google-client-123',
			'client_secret' => $raw_secret,
			'allow_auto_register' => '1',
		]);

		$response->assertRedirect('admin/configuracoes-autenticacao');
		$response->assertSessionHas('success');

		$stored_encrypted = (string) $this->grabFromDatabase('auth_provider_settings', 'client_secret_encrypted', ['provider' => 'google']);
		$this->assertNotEmpty($stored_encrypted);
		$this->assertNotSame($raw_secret, $stored_encrypted);

		$encryption = new \Credential_encryption_library();
		$this->assertSame($raw_secret, $encryption->decrypt($stored_encrypted));

		$view_response = $this->actingAsAdmin()->get('admin/configuracoes-autenticacao');
		$view_response->assertOk();
		$view_response->assertDontSee($raw_secret);

		$second_response = $this->actingAsAdmin()->post('admin/configuracoes-autenticacao/salvar', [
			'provider' => 'google',
			'client_id' => 'google-client-456',
			'client_secret' => '',
			'allow_auto_register' => '0',
		]);

		$second_response->assertRedirect('admin/configuracoes-autenticacao');
		$stored_after_blank = (string) $this->grabFromDatabase('auth_provider_settings', 'client_secret_encrypted', ['provider' => 'google']);
		$this->assertSame($raw_secret, $encryption->decrypt($stored_after_blank));
	}

	/**
	 * Test form validation fails when provider field is missing.
	 *
	 * @return void
	 */
	public function test_missing_provider_fails_form_validation(): void
	{
		$response = $this->actingAsAdmin()->post('admin/configuracoes-autenticacao/salvar', [
			'provider' => '',
			'is_enabled' => '1',
		]);

		$response->assertOk();
		$response->assertSee('Configurações de Autenticação');
	}
}
