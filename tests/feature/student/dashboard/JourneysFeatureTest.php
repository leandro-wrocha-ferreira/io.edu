<?php

namespace tests\feature\student\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student learning journeys route.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class JourneysFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/jornadas');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can access journeys listing.
	 *
	 * @return void
	 */
	public function test_student_can_access_journeys(): void
	{
		$response = $this->actingAsStudent()->get('aluno/jornadas');

		$response->assertOk();
		$response->assertSee('Trilhas & Jornadas');
	}
}
