<?php

namespace tests\feature\admin\cost_centers;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for cost center update in admin panel.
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
		$response = $this->get('admin/centros-de-custo/editar/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access edit cost center and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_update_cost_center(): void
	{
		$response = $this->actingAsStudent()->get('admin/centros-de-custo/editar/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view edit cost center form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_edit_cost_center_form(): void
	{
		$cost_center_id = $this->haveInDatabase('cost_centers', [
			'name' => 'Centro Form Edit',
			'description' => 'Desc',
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/centros-de-custo/editar/' . $cost_center_id);

		$response->assertOk();
		$response->assertSee('Editar Centro de Custo');
	}

	/**
	 * Test validation failure when name is missing on update.
	 *
	 * @return void
	 */
	public function test_update_cost_center_fails_when_name_is_missing(): void
	{
		$cost_center_id = $this->haveInDatabase('cost_centers', [
			'name' => 'Centro Valida Edit',
			'description' => 'Desc',
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/centros-de-custo/editar/' . $cost_center_id, [
			'name' => '',
		]);

		$response->assertOk();
		$response->assertSee('Editar Centro de Custo');
	}

	/**
	 * Test that admin can update cost center successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_update_cost_center_successfully(): void
	{
		$cost_center_id = $this->haveInDatabase('cost_centers', [
			'name' => 'Centro Para Editar ' . time(),
			'description' => 'Descrição inicial',
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$new_name = 'Centro Atualizado ' . time();

		$response = $this->actingAsAdmin()->post('admin/centros-de-custo/editar/' . $cost_center_id, [
			'name' => $new_name,
			'description' => 'Descrição atualizada',
			'is_active' => '0',
		]);

		$response->assertRedirect('admin/centros-de-custo');
		$this->seeInDatabase('cost_centers', [
			'id' => $cost_center_id,
			'name' => $new_name,
			'is_active' => 0,
		]);
	}
}
