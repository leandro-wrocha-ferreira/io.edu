<?php

namespace tests\feature\admin\reports;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for financial reports dashboard.
 */
class FinancialFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login from financial reports route.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/relatorios/financeiros');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access financial reports and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_financial_reports(): void
	{
		$response = $this->actingAsStudent()->get('admin/relatorios/financeiros');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view financial reports page.
	 *
	 * @return void
	 */
	public function test_admin_can_view_financial_reports_page(): void
	{
		$response = $this->actingAsAdmin()->get('admin/relatorios/financeiros');

		$response->assertStatus(200);
		$response->assertSee('Relatórios Financeiros');
	}
}
