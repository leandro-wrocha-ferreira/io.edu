<?php

namespace tests\feature\admin\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin dashboard route.
 */
class IndexFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/painel');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access admin panel and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_admin_dashboard(): void
	{
		$response = $this->actingAsStudent()->get('admin/painel');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can access admin panel successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_access_dashboard(): void
	{
		$response = $this->actingAsAdmin()->get('admin/painel');

		$response->assertOk();
		$response->assertSee('Painel Administrativo');
	}
}
