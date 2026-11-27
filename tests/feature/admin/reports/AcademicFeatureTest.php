<?php

namespace tests\feature\admin\reports;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for academic reports dashboard.
 */
class AcademicFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login from base reports route.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login_from_reports(): void
	{
		$response = $this->get('admin/relatorios');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that guest is redirected to login from academic reports route.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login_from_academic_reports(): void
	{
		$response = $this->get('admin/relatorios/academicos');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access academic reports and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_academic_reports(): void
	{
		$response = $this->actingAsStudent()->get('admin/relatorios/academicos');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view academic reports page via base route.
	 *
	 * @return void
	 */
	public function test_admin_can_view_academic_reports_via_base_route(): void
	{
		$response = $this->actingAsAdmin()->get('admin/relatorios');

		$response->assertStatus(200);
		$response->assertSee('Relatórios Acadêmicos');
	}

	/**
	 * Test that admin can view academic reports page via academic route.
	 *
	 * @return void
	 */
	public function test_admin_can_view_academic_reports_page(): void
	{
		$response = $this->actingAsAdmin()->get('admin/relatorios/academicos');

		$response->assertStatus(200);
		$response->assertSee('Relatórios Acadêmicos');
	}
}
