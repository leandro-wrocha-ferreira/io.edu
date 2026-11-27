<?php

namespace tests\feature\admin\cost_centers;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for cost center creation in admin panel.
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
		$response = $this->get('admin/centros-de-custo/novo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access create cost center and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_create_cost_center(): void
	{
		$response = $this->actingAsStudent()->get('admin/centros-de-custo/novo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view create cost center form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_create_cost_center_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/centros-de-custo/novo');

		$response->assertOk();
		$response->assertSee('Novo Centro de Custo');
	}

	/**
	 * Test validation failure when name is missing.
	 *
	 * @return void
	 */
	public function test_create_cost_center_fails_when_name_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/centros-de-custo/novo', [
			'name' => '',
		]);

		$response->assertOk();
		$response->assertSee('Novo Centro de Custo');
	}

	/**
	 * Test validation failure when name is shorter than 2 characters.
	 *
	 * @return void
	 */
	public function test_create_cost_center_fails_when_name_is_too_short(): void
	{
		$response = $this->actingAsAdmin()->post('admin/centros-de-custo/novo', [
			'name' => 'A',
		]);

		$response->assertOk();
		$response->assertSee('Novo Centro de Custo');
	}

	/**
	 * Test validation failure when description exceeds 255 characters.
	 *
	 * @return void
	 */
	public function test_create_cost_center_fails_when_description_is_too_long(): void
	{
		$response = $this->actingAsAdmin()->post('admin/centros-de-custo/novo', [
			'name' => 'Centro Valido',
			'description' => str_repeat('D', 256),
		]);

		$response->assertOk();
		$response->assertSee('Novo Centro de Custo');
	}

	/**
	 * Test that admin can create a cost center successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_create_cost_center_successfully(): void
	{
		$name = 'Centro de Custo TI ' . time();

		$response = $this->actingAsAdmin()->post('admin/centros-de-custo/novo', [
			'name' => $name,
			'description' => 'Custos com infraestrutura de TI',
			'is_active' => '1',
		]);

		$response->assertRedirect('admin/centros-de-custo');
		$this->seeInDatabase('cost_centers', ['name' => $name, 'is_active' => 1]);
	}
}
