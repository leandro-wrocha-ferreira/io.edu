<?php

namespace tests\feature\admin\evaluations;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin evaluation edit form.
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
		$response = $this->get('admin/avaliacoes/1/editar');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access evaluation edit form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_evaluation_edit_form(): void
	{
		$response = $this->actingAsStudent()->get('admin/avaliacoes/1/editar');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view evaluation edit form page.
	 *
	 * @return void
	 */
	public function test_admin_can_view_evaluation_edit_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/avaliacoes/1/editar');

		$response->assertStatus(200);
		$response->assertSee('Editar Avaliação');
	}
}
