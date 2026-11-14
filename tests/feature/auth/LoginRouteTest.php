<?php

namespace tests\feature\auth;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for authentication routes (/entrar, /sair).
 */
class LoginRouteTest extends FeatureTestCase
{
	/**
	 * Test that GET /entrar renders the login form page.
	 *
	 * @return void
	 */
	public function test_login_page_renders_successfully(): void
	{
		$response = $this->get('entrar');

		$response->assertOk();
		$response->assertSee('name="email"');
		$response->assertSee('name="password"');
	}

	/**
	 * Test that POST /entrar authenticates seeded user and redirects to panel.
	 *
	 * @return void
	 */
	public function test_user_can_login_successfully_with_valid_credentials(): void
	{
		$response = $this->post('entrar', [
			'email' => 'adminmaster@inverta.com',
			'password' => 'admin',
		]);

		$response->assertRedirect();
		$response->assertSessionHas('logged_in', true);
		$response->assertSessionHas('user_email', 'adminmaster@inverta.com');
	}

	/**
	 * Test that POST /entrar fails when invalid credentials are provided.
	 *
	 * @return void
	 */
	public function test_login_fails_with_invalid_credentials(): void
	{
		$response = $this->post('entrar', [
			'email' => 'adminmaster@inverta.com',
			'password' => 'wrong-password-123',
		]);

		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test that POST /entrar with blank fields re-renders form with validation errors.
	 *
	 * @return void
	 */
	public function test_login_validation_fails_with_blank_fields(): void
	{
		$response = $this->post('entrar', [
			'email' => '',
			'password' => '',
		]);

		$response->assertOk();
		$response->assertSee('name="email"');
		$response->assertSessionMissing('logged_in');
	}

	/**
	 * Test that already authenticated user is redirected away from login form.
	 *
	 * @return void
	 */
	public function test_already_authenticated_user_redirects_away_from_login(): void
	{
		$response = $this->actingAsAdminMaster()->get('entrar');

		$response->assertRedirect();
	}

	/**
	 * Test that GET /sair destroys session and redirects to login.
	 *
	 * @return void
	 */
	public function test_user_can_logout_successfully(): void
	{
		$response = $this->actingAsAdminMaster()->get('sair');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test database assertions (seeInDatabase, grabFromDatabase, dontSeeInDatabase).
	 *
	 * @return void
	 */
	public function test_database_assertions(): void
	{
		$this->seeInDatabase('users', [
			'email' => 'adminmaster@inverta.com',
		]);

		$this->dontSeeInDatabase('users', [
			'email' => 'nonexistent_user_9999@example.com',
		]);

		$userId = $this->grabFromDatabase('users', 'id', [
			'email' => 'adminmaster@inverta.com',
		]);

		$this->assertNotEmpty($userId);
	}
}
