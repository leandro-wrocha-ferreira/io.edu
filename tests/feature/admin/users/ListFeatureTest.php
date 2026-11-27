<?php

namespace tests\feature\admin\users;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin users listing and datatables endpoint.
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
		$response = $this->get('admin/usuarios');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access users listing and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_users_list(): void
	{
		$response = $this->actingAsStudent()->get('admin/usuarios');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can list users view.
	 *
	 * @return void
	 */
	public function test_admin_can_access_users_index(): void
	{
		$response = $this->actingAsAdmin()->get('admin/usuarios');

		$response->assertOk();
		$response->assertSee('Gestão de Usuários');
	}

	/**
	 * Test that ajax_data endpoint returns datatable json.
	 *
	 * @return void
	 */
	public function test_admin_can_fetch_users_ajax_data(): void
	{
		$response = $this->actingAsAdmin()->get('admin/usuarios/dados?draw=1&start=0&length=10');

		$response->assertOk();
		$response->assertJson([
			'draw' => 1,
		]);

		$data = $response->decodeJson();
		$this->assertArrayHasKey('recordsTotal', $data);
		$this->assertArrayHasKey('recordsFiltered', $data);
		$this->assertArrayHasKey('data', $data);
	}
}
