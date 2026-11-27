<?php

namespace tests\feature\admin\courses;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin courses listing and datatables endpoint.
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
		$response = $this->get('admin/cursos');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access courses management and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_courses(): void
	{
		$response = $this->actingAsStudent()->get('admin/cursos');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can access courses index view.
	 *
	 * @return void
	 */
	public function test_admin_can_access_courses_index(): void
	{
		$response = $this->actingAsAdmin()->get('admin/cursos');

		$response->assertOk();
		$response->assertSee('Gerenciamento de Cursos');
	}

	/**
	 * Test that admin can fetch courses datatables ajax data.
	 *
	 * @return void
	 */
	public function test_admin_can_fetch_courses_ajax_data(): void
	{
		$response = $this->actingAsAdmin()->get('admin/cursos/dados?draw=1&start=0&length=10');

		$response->assertOk();
		$response->assertJson([
			'draw' => 1,
		]);
	}
}
