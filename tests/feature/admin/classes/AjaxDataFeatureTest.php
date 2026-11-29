<?php

namespace tests\feature\admin\classes;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin classes DataTables AJAX endpoint (admin/turmas/dados).
 */
class AjaxDataFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/turmas/dados');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student receives 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_student_cannot_fetch_classes_data(): void
	{
		$response = $this->actingAsStudent()->get('admin/turmas/dados');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin receives valid JSON DataTables payload.
	 *
	 * @return void
	 */
	public function test_admin_can_fetch_classes_ajax_data(): void
	{
		$response = $this->actingAsAdmin()->get('admin/turmas/dados?draw=1&start=0&length=10');

		$response->assertStatus(200);
		$payload = json_decode($response->getContent(), true);
		$this->assertIsArray($payload);
		$this->assertArrayHasKey('draw', $payload);
		$this->assertArrayHasKey('recordsTotal', $payload);
		$this->assertArrayHasKey('recordsFiltered', $payload);
		$this->assertArrayHasKey('data', $payload);
	}
}
