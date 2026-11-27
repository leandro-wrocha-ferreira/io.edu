<?php

namespace tests\feature\student\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student main dashboard.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class HomeFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login when accessing student dashboard.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/painel');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that logged-in student can access student dashboard successfully.
	 *
	 * @return void
	 */
	public function test_student_can_access_dashboard(): void
	{
		$response = $this->actingAsStudent()->get('aluno/painel');

		$response->assertOk();
		$response->assertSee('Meu Painel');
	}

	/**
	 * Test that admin can also view student dashboard view.
	 *
	 * @return void
	 */
	public function test_admin_can_access_student_dashboard(): void
	{
		$response = $this->actingAsAdmin()->get('aluno/painel');

		$response->assertOk();
		$response->assertSee('Meu Painel');
	}
}
