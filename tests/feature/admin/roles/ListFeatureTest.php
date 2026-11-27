<?php

namespace tests\feature\admin\roles;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin roles listing and datatables endpoint.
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
		$response = $this->get('admin/perfis');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access roles listing and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_roles_list(): void
	{
		$response = $this->actingAsStudent()->get('admin/perfis');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can access roles index view.
	 *
	 * @return void
	 */
	public function test_admin_can_access_roles_index(): void
	{
		$response = $this->actingAsAdmin()->get('admin/perfis');

		$response->assertOk();
		$response->assertSee('Perfis e Permissões');
	}

	/**
	 * Test that admin can fetch roles datatables ajax data.
	 *
	 * @return void
	 */
	public function test_admin_can_fetch_roles_ajax_data(): void
	{
		$response = $this->actingAsAdmin()->get('admin/perfis/dados?draw=1&start=0&length=10');

		$response->assertOk();
		$response->assertJson([
			'draw' => 1,
		]);
	}
}
