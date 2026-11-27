<?php

namespace tests\feature\admin\cost_centers;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin cost centers listing and datatables endpoint.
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
		$response = $this->get('admin/centros-de-custo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access cost centers and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_cost_centers(): void
	{
		$response = $this->actingAsStudent()->get('admin/centros-de-custo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can access cost centers index view.
	 *
	 * @return void
	 */
	public function test_admin_can_access_cost_centers_index(): void
	{
		$response = $this->actingAsAdmin()->get('admin/centros-de-custo');

		$response->assertOk();
		$response->assertSee('Centros de Custo');
	}

	/**
	 * Test that admin can fetch cost centers datatables ajax data.
	 *
	 * @return void
	 */
	public function test_admin_can_fetch_cost_centers_ajax_data(): void
	{
		$this->haveInDatabase('cost_centers', [
			'name' => 'Centro AJAX ' . time(),
			'description' => 'Descrição do centro de custo',
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/centros-de-custo/dados?draw=1&start=0&length=10');

		$response->assertOk();
		$response->assertJson([
			'draw' => 1,
		]);
	}
}
