<?php

namespace tests\feature\admin\categories;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for category update in admin panel.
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
		$response = $this->get('admin/categorias/editar/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access edit category and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_update_category(): void
	{
		$response = $this->actingAsStudent()->get('admin/categorias/editar/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view edit category form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_edit_category_form(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Categoria Form Edit',
			'slug' => 'cat_form_edit_' . time(),
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/categorias/editar/' . $category_id);

		$response->assertOk();
		$response->assertSee('Editar Categoria');
	}

	/**
	 * Test validation failure when name is missing on update.
	 *
	 * @return void
	 */
	public function test_update_category_fails_when_name_is_missing(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Categoria Valida Edit',
			'slug' => 'cat_val_edit_' . time(),
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/categorias/editar/' . $category_id, [
			'name' => '',
			'status' => 'active',
		]);

		$response->assertOk();
		$response->assertSee('Editar Categoria');
	}

	/**
	 * Test that admin can update category successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_update_category_successfully(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Categoria Inicial',
			'slug' => 'cat_init_' . time(),
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$new_name = 'Categoria Atualizada ' . time();
		$new_slug = 'cat-updated-' . time();

		$response = $this->actingAsAdmin()->post('admin/categorias/editar/' . $category_id, [
			'name' => $new_name,
			'slug' => $new_slug,
			'status' => 'inactive',
		]);

		$response->assertRedirect('admin/categorias');
		$this->seeInDatabase('categories', [
			'id' => $category_id,
			'name' => $new_name,
			'status' => 'inactive',
		]);
	}
}
