<?php

namespace tests\feature\admin\categories;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin categories listing and datatables endpoint.
 */
class ListFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/categorias');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access categories and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_categories(): void
	{
		$response = $this->actingAsStudent()->get('admin/categorias');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can access categories index view.
	 *
	 * @return void
	 */
	public function test_admin_can_access_categories_index(): void
	{
		$response = $this->actingAsAdmin()->get('admin/categorias');

		$response->assertOk();
		$response->assertSee('Categorias de Cursos');
	}

	/**
	 * Test that admin can fetch categories datatables ajax data.
	 *
	 * @return void
	 */
	public function test_admin_can_fetch_categories_ajax_data(): void
	{
		$slug = 'categoria_ajax_' . time();
		$this->haveInDatabase('categories', [
			'name' => 'Categoria AJAX',
			'slug' => $slug,
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/categorias/dados?draw=1&start=0&length=10');

		$response->assertOk();
		$response->assertJson([
			'draw' => 1,
		]);
	}

	/**
	 * Test that a non-admin custom role without permission receives 403.
	 *
	 * @return void
	 */
	public function test_custom_role_without_permission_receives_403(): void
	{
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Editor Sem Permissao',
			'slug' => 'editor-sem-perm-' . time(),
			'description' => 'Perfil customizado sem permissoes',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Editor Sem Permissao',
			'email' => 'editor_noperm_' . time() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $role_id,
		]);

		$response = $this->actingAs([
			'user_id' => $user_id,
			'user_name' => 'Editor Sem Permissao',
			'user_email' => 'editor_noperm@ioedu.com.br',
			'user_role' => 'editor-sem-perm',
			'is_admin' => false,
			'logged_in' => true,
		])->get('admin/categorias');

		$response->assertStatus(403);
	}

	/**
	 * Test that a non-admin custom role with categories.view permission can access categories.
	 *
	 * @return void
	 */
	public function test_custom_role_with_permission_can_access_categories(): void
	{
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Editor Categorias',
			'slug' => 'editor-categorias-' . time(),
			'description' => 'Perfil customizado com permissao de categorias',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$permission_id = (int) $this->grabFromDatabase('permissions', 'id', ['slug' => 'categories.view']);

		$this->haveInDatabase('role_permissions', [
			'role_id' => $role_id,
			'permission_id' => $permission_id,
		]);

		$user_id = $this->haveInDatabase('users', [
			'name' => 'Editor Categorias',
			'email' => 'editor_perm_' . time() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$this->haveInDatabase('user_roles', [
			'user_id' => $user_id,
			'role_id' => $role_id,
		]);

		$response = $this->actingAs([
			'user_id' => $user_id,
			'user_name' => 'Editor Categorias',
			'user_email' => 'editor_perm@ioedu.com.br',
			'user_role' => 'editor-categorias',
			'is_admin' => false,
			'logged_in' => true,
		])->get('admin/categorias');

		$response->assertOk();
		$response->assertSee('Categorias de Cursos');
	}
}
