<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for user logout flow.
 */
class LogoutFeatureTest extends FeatureTestCase
{
	/**
	 * Test that logged-in user can logout and session is destroyed.
	 *
	 * @return void
	 */
	public function test_authenticated_user_can_logout_successfully(): void
	{
		$response = $this->actingAsAdmin()->get('sair');

		$response->assertRedirect('entrar');
		$response->assertSessionMissing('logged_in');
		$response->assertSessionMissing('user_id');
	}

	/**
	 * Test that guest accessing logout is safely redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_accessing_logout_redirects_to_login(): void
	{
		$response = $this->get('sair');

		$response->assertRedirect('entrar');
	}
}
