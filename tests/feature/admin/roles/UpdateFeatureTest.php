<?php

namespace tests\feature\admin\roles;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for role update in admin panel.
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
		$response = $this->get('admin/perfis/editar/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access edit role form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_update_role(): void
	{
		$response = $this->actingAsStudent()->get('admin/perfis/editar/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view edit role form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_edit_role_form(): void
	{
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Perfil Form Edit',
			'slug' => 'slug_form_edit_' . time(),
			'description' => 'Desc',
			'created_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/perfis/editar/' . $role_id);

		$response->assertOk();
		$response->assertSee('Editar Perfil');
	}

	/**
	 * Test validation failure when name is missing on update.
	 *
	 * @return void
	 */
	public function test_update_role_fails_when_name_is_missing(): void
	{
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Perfil Valida Update',
			'slug' => 'slug_valida_up_' . time(),
			'created_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/perfis/editar/' . $role_id, [
			'name' => '',
			'slug' => 'slug_valido',
		]);

		$response->assertOk();
		$response->assertSee('Editar Perfil');
	}

	/**
	 * Test that admin can update role successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_update_role_successfully(): void
	{
		$initial_slug = 'perfil_edit_' . time();
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Perfil Para Editar',
			'slug' => $initial_slug,
			'description' => 'Inicial',
			'created_at' => date('Y-m-d H:i:s'),
		]);

		$permissions = $this->db->select('id')->limit(1)->get('permissions')->result_array();
		$permission_ids = array_map('intval', array_column($permissions, 'id'));

		$new_slug = 'perfil_updated_' . time();
		$new_name = 'Perfil Editado ' . time();

		$response = $this->actingAsAdmin()->post('admin/perfis/editar/' . $role_id, [
			'name' => $new_name,
			'slug' => $new_slug,
			'description' => 'Atualizado',
			'permission_ids' => $permission_ids,
		]);

		$response->assertRedirect('admin/perfis');
		$this->seeInDatabase('roles', ['id' => $role_id, 'slug' => $new_slug, 'name' => $new_name]);
	}
}
