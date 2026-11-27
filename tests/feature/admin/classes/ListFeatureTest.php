<?php

namespace tests\feature\admin\classes;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin classes cohort listing.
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
		$response = $this->get('admin/turmas');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access classes listing and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_classes_list(): void
	{
		$response = $this->actingAsStudent()->get('admin/turmas');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view classes listing page.
	 *
	 * @return void
	 */
	public function test_admin_can_view_classes_list_page(): void
	{
		$response = $this->actingAsAdmin()->get('admin/turmas');

		$response->assertStatus(200);
		$response->assertSee('Gerenciamento de Turmas');
	}
}
