<?php

namespace tests\feature\admin\categories;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for category creation in admin panel.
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
		$response = $this->get('admin/categorias/nova');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access create category and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_create_category(): void
	{
		$response = $this->actingAsStudent()->get('admin/categorias/nova');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view create category form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_create_category_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/categorias/nova');

		$response->assertOk();
		$response->assertSee('Nova Categoria');
		$response->assertDontSee('id="category-slug"');
	}

	/**
	 * Test validation failure when name is missing.
	 *
	 * @return void
	 */
	public function test_create_category_fails_when_name_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/categorias/nova', [
			'name' => '',
			'status' => 'active',
		]);

		$response->assertOk();
		$response->assertSee('Nova Categoria');
		$response->assertDontSee('id="category-slug"');
	}

	/**
	 * Test validation failure when name is too short.
	 *
	 * @return void
	 */
	public function test_create_category_fails_when_name_is_too_short(): void
	{
		$response = $this->actingAsAdmin()->post('admin/categorias/nova', [
			'name' => 'A',
			'status' => 'active',
		]);

		$response->assertOk();
		$response->assertSee('Nova Categoria');
		$response->assertDontSee('id="category-slug"');
	}

	/**
	 * Test validation failure when status is missing or invalid.
	 *
	 * @return void
	 */
	public function test_create_category_fails_with_invalid_status(): void
	{
		$response = $this->actingAsAdmin()->post('admin/categorias/nova', [
			'name' => 'Categoria Valida',
			'status' => 'status_invalido',
		]);

		$response->assertOk();
		$response->assertSee('Nova Categoria');
		$response->assertDontSee('id="category-slug"');
	}

	/**
	 * Test that admin can create a category successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_create_category_successfully(): void
	{
		$name = 'Categoria Teste ' . time();

		$response = $this->actingAsAdmin()->post('admin/categorias/nova', [
			'name' => $name,
			'status' => 'active',
		]);

		$response->assertRedirect('admin/categorias');
		$this->seeInDatabase('categories', ['name' => $name, 'status' => 'active']);
	}
}
