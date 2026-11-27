<?php

namespace tests\feature\student\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student virtual classroom route.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ClassroomFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/aula/introducao-ao-curso');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can access the classroom view.
	 *
	 * @return void
	 */
	public function test_student_can_access_classroom(): void
	{
		$response = $this->actingAsStudent()->get('aluno/aula/introducao-ao-curso');

		$response->assertOk();
		$response->assertSee('Sala de Aula');
	}
}
