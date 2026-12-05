<?php

namespace tests\feature\student\orders;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student orders list.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class IndexFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/pedidos');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that logged-in student can view orders page.
	 *
	 * @return void
	 */
	public function test_student_can_view_orders_list(): void
	{
		$response = $this->actingAsStudent()->get('aluno/pedidos');

		$response->assertOk();
		$response->assertSee('Meus Pedidos');
	}
}
