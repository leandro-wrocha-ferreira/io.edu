<?php

namespace tests\feature\student\checkout;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student checkout CEP lookup endpoint.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class LookupCepFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/cep/01310000');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that cached postal code in database returns JSON with found true.
	 *
	 * @return void
	 */
	public function test_cached_postal_code_returns_json(): void
	{
		$this->haveInDatabase('postal_codes', [
			'postal_code' => '01310000',
			'street' => 'Avenida Paulista',
			'neighborhood' => 'Bela Vista',
			'city' => 'São Paulo',
			'state' => 'SP',
			'source' => 'viacep',
		]);

		$response = $this->actingAsStudent()->get('aluno/cep/01310000');

		$response->assertOk();
		$response->assertJson([
			'found' => true,
			'source' => 'database',
			'postal_code' => '01310000',
			'street' => 'Avenida Paulista',
			'state' => 'SP',
		]);
	}

	/**
	 * Test that invalid postal code format returns 422 JSON.
	 *
	 * @return void
	 */
	public function test_invalid_postal_code_returns_422(): void
	{
		$response = $this->actingAsStudent()
			->withHeader('X-App-Json', 'application/json')
			->get('aluno/cep/123');

		$response->assertStatus(422);
	}
}
