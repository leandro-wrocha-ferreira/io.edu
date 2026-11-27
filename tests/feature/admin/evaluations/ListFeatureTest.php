<?php

namespace tests\feature\admin\evaluations;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin evaluations listing.
 */
class ListFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/avaliacoes');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access evaluations list and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_evaluations_list(): void
	{
		$response = $this->actingAsStudent()->get('admin/avaliacoes');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view evaluations list page.
	 *
	 * @return void
	 */
	public function test_admin_can_view_evaluations_list_page(): void
	{
		$response = $this->actingAsAdmin()->get('admin/avaliacoes');

		$response->assertStatus(200);
		$response->assertSee('Gerenciamento de Avaliações');
	}
}
