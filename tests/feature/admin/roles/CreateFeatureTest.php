<?php

namespace tests\feature\admin\roles;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for role creation in admin panel.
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
		$response = $this->get('admin/perfis/novo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access create role form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_create_role(): void
	{
		$response = $this->actingAsStudent()->get('admin/perfis/novo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view create role form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_create_role_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/perfis/novo');

		$response->assertOk();
		$response->assertSee('Novo Perfil');
	}

	/**
	 * Test validation failure when name is missing.
	 *
	 * @return void
	 */
	public function test_create_role_fails_when_name_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/perfis/novo', [
			'name' => '',
			'slug' => 'slug_valido',
		]);

		$response->assertOk();
		$response->assertSee('Novo Perfil');
	}

	/**
	 * Test validation failure when name is shorter than 3 characters.
	 *
	 * @return void
	 */
	public function test_create_role_fails_when_name_is_too_short(): void
	{
		$response = $this->actingAsAdmin()->post('admin/perfis/novo', [
			'name' => 'AB',
			'slug' => 'slug_valido',
		]);

		$response->assertOk();
		$response->assertSee('Novo Perfil');
	}

	/**
	 * Test validation failure when slug is missing.
	 *
	 * @return void
	 */
	public function test_create_role_fails_when_slug_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/perfis/novo', [
			'name' => 'Nome Valido',
			'slug' => '',
		]);

		$response->assertOk();
		$response->assertSee('Novo Perfil');
	}

	/**
	 * Test validation failure when slug contains invalid characters.
	 *
	 * @return void
	 */
	public function test_create_role_fails_when_slug_has_invalid_characters(): void
	{
		$response = $this->actingAsAdmin()->post('admin/perfis/novo', [
			'name' => 'Nome Valido',
			'slug' => 'slug com espacos e ponto.',
		]);

		$response->assertOk();
		$response->assertSee('Novo Perfil');
	}

	/**
	 * Test that admin can create a role successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_create_role_successfully(): void
	{
		$slug = 'perfil_teste_' . time();
		$name = 'Perfil Teste ' . time();
		$permissions = $this->db->select('id')->limit(2)->get('permissions')->result_array();
		$permission_ids = array_map('intval', array_column($permissions, 'id'));

		$response = $this->actingAsAdmin()->post('admin/perfis/novo', [
			'name' => $name,
			'slug' => $slug,
			'description' => 'Descrição do perfil de teste',
			'permission_ids' => $permission_ids,
		]);

		$response->assertRedirect('admin/perfis');
		$this->seeInDatabase('roles', ['slug' => $slug, 'name' => $name]);
	}
}
