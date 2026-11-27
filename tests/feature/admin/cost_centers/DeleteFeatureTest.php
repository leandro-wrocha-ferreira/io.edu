<?php

namespace tests\feature\admin\cost_centers;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for cost center deletion route.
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
		$response = $this->get('admin/centros-de-custo/excluir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot delete cost centers and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_delete_cost_center(): void
	{
		$response = $this->actingAsStudent()->get('admin/centros-de-custo/excluir/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can delete a cost center successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_delete_cost_center_successfully(): void
	{
		$cost_center_id = $this->haveInDatabase('cost_centers', [
			'name' => 'Centro Para Deletar ' . time(),
			'description' => 'Excluir',
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/centros-de-custo/excluir/' . $cost_center_id);

		$response->assertRedirect('admin/centros-de-custo');
		$this->seeSoftDeletedInDatabase('cost_centers', ['id' => $cost_center_id]);
	}
}
