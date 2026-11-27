<?php

namespace tests\feature\admin\categories;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for category deletion route.
 */
class DeleteFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/categorias/excluir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot delete categories and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_delete_category(): void
	{
		$response = $this->actingAsStudent()->get('admin/categorias/excluir/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can delete a category successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_delete_category_successfully(): void
	{
		$slug = 'cat_del_' . time();
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Categoria Excluir',
			'slug' => $slug,
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/categorias/excluir/' . $category_id);

		$response->assertRedirect('admin/categorias');
		$this->seeSoftDeletedInDatabase('categories', ['id' => $category_id]);
	}
}
