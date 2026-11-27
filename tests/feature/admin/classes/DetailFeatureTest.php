<?php

namespace tests\feature\admin\classes;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin class cohort detail view.
 */
class DetailFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/turmas/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access class detail and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_class_detail(): void
	{
		$response = $this->actingAsStudent()->get('admin/turmas/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view class detail page.
	 *
	 * @return void
	 */
	public function test_admin_can_view_class_detail(): void
	{
		$response = $this->actingAsAdmin()->get('admin/turmas/1');

		$response->assertStatus(200);
	}
}
