<?php

namespace tests\feature\admin\payment_configurations;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for payment configuration creation in admin panel.
 */
class CreateFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/configuracoes-pagamento/novo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access create payment configuration and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_create_payment_configuration(): void
	{
		$response = $this->actingAsStudent()->get('admin/configuracoes-pagamento/novo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view create payment configuration form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_create_payment_configuration_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/configuracoes-pagamento/novo');

		$response->assertOk();
		$response->assertSee('Nova Configuração de Pagamento');
		$response->assertDontSee('id="config-description"');
	}

	/**
	 * Test validation failure when name is missing.
	 *
	 * @return void
	 */
	public function test_create_payment_configuration_fails_when_name_is_missing(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$response = $this->actingAsAdmin()->post('admin/configuracoes-pagamento/novo', [
			'name' => '',
			'provider_id' => $provider_id,
			'environment' => 'sandbox',
			'api_key' => 'live_key_123',
			'allowed_methods' => ['pix'],
		]);

		$response->assertOk();
		$response->assertSee('Nova Configuração de Pagamento');
		$response->assertDontSee('id="config-description"');
	}

	/**
	 * Test validation failure when provider_id is invalid.
	 *
	 * @return void
	 */
	public function test_create_payment_configuration_fails_when_provider_is_invalid(): void
	{
		$response = $this->actingAsAdmin()->post('admin/configuracoes-pagamento/novo', [
			'name' => 'Gateway Valido',
			'provider_id' => '0',
			'environment' => 'sandbox',
			'api_key' => 'live_key_123',
			'allowed_methods' => ['pix'],
		]);

		$response->assertOk();
		$response->assertSee('Nova Configuração de Pagamento');
		$response->assertDontSee('id="config-description"');
	}

	/**
	 * Test validation failure when environment is invalid.
	 *
	 * @return void
	 */
	public function test_create_payment_configuration_fails_when_environment_is_invalid(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$response = $this->actingAsAdmin()->post('admin/configuracoes-pagamento/novo', [
			'name' => 'Gateway Valido',
			'provider_id' => $provider_id,
			'environment' => 'invalid_env',
			'api_key' => 'live_key_123',
			'allowed_methods' => ['pix'],
		]);

		$response->assertOk();
		$response->assertSee('Nova Configuração de Pagamento');
		$response->assertDontSee('id="config-description"');
	}

	/**
	 * Test validation failure when api_key is missing.
	 *
	 * @return void
	 */
	public function test_create_payment_configuration_fails_when_api_key_is_missing(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$response = $this->actingAsAdmin()->post('admin/configuracoes-pagamento/novo', [
			'name' => 'Gateway Valido',
			'provider_id' => $provider_id,
			'environment' => 'sandbox',
			'api_key' => '',
			'allowed_methods' => ['pix'],
		]);

		$response->assertOk();
		$response->assertSee('Nova Configuração de Pagamento');
		$response->assertDontSee('id="config-description"');
	}

	/**
	 * Test validation failure when allowed_methods is not selected.
	 *
	 * @return void
	 */
	public function test_create_payment_configuration_fails_when_allowed_methods_is_empty(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$response = $this->actingAsAdmin()->post('admin/configuracoes-pagamento/novo', [
			'name' => 'Gateway Valido',
			'provider_id' => $provider_id,
			'environment' => 'sandbox',
			'api_key' => 'live_key_123',
		]);

		$response->assertOk();
		$response->assertSee('Nova Configuração de Pagamento');
		$response->assertDontSee('id="config-description"');
	}

	/**
	 * Test that admin can create a payment configuration successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_create_payment_configuration_successfully(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$name = 'Gateway Produção ' . time();

		$response = $this->actingAsAdmin()->post('admin/configuracoes-pagamento/novo', [
			'name' => $name,
			'provider_id' => $provider_id,
			'environment' => 'sandbox',
			'api_key' => 'live_api_key_test_123456789',
			'webhook_secret' => 'whsec_test_secret_key',
			'allowed_methods' => ['pix', 'credit_card'],
			'is_active' => '1',
		]);

		$response->assertRedirect('admin/configuracoes-pagamento');
		$this->seeInDatabase('payment_configurations', ['name' => $name, 'is_active' => 1]);
	}
}
