<?php

namespace tests\feature\admin\classes;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin class cohort creation form.
 */
class CreateFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/turmas/novo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access class creation form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_class_create_form(): void
	{
		$response = $this->actingAsStudent()->get('admin/turmas/novo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view class creation form page.
	 *
	 * @return void
	 */
	public function test_admin_can_view_class_create_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/turmas/novo');

		$response->assertStatus(200);
		$response->assertSee('Nova Turma');
	}
}
