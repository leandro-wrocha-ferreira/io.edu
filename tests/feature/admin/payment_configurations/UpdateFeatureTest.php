<?php

namespace tests\feature\admin\payment_configurations;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for payment configuration update in admin panel.
 */
class UpdateFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/configuracoes-pagamento/editar/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access edit payment configuration and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_update_payment_configuration(): void
	{
		$response = $this->actingAsStudent()->get('admin/configuracoes-pagamento/editar/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view edit payment configuration form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_edit_payment_configuration_form(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$credential_id = $this->haveInDatabase('payment_credentials', [
			'provider_id' => $provider_id,
			'name' => 'Credencial Form Edit',
			'environment' => 'sandbox',
			'api_key_encrypted' => base64_encode(str_repeat('a', 32)),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$account_id = $this->haveInDatabase('payment_accounts', [
			'provider_id' => $provider_id,
			'credential_id' => $credential_id,
			'name' => 'Conta Form Edit',
			'environment' => 'sandbox',
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$config_id = $this->haveInDatabase('payment_configurations', [
			'name' => 'Config Form Edit ' . time(),
			'payment_account_id' => $account_id,
			'allowed_methods' => json_encode(['pix']),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/configuracoes-pagamento/editar/' . $config_id);

		$response->assertOk();
		$response->assertSee('Editar Configuração');
		$response->assertDontSee('id="config-description"');
	}

	/**
	 * Test validation failure when name is missing on update.
	 *
	 * @return void
	 */
	public function test_update_payment_configuration_fails_when_name_is_missing(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$credential_id = $this->haveInDatabase('payment_credentials', [
			'provider_id' => $provider_id,
			'name' => 'Credencial Valida Edit',
			'environment' => 'sandbox',
			'api_key_encrypted' => base64_encode(str_repeat('a', 32)),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$account_id = $this->haveInDatabase('payment_accounts', [
			'provider_id' => $provider_id,
			'credential_id' => $credential_id,
			'name' => 'Conta Valida Edit',
			'environment' => 'sandbox',
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$config_id = $this->haveInDatabase('payment_configurations', [
			'name' => 'Config Valida Edit ' . time(),
			'payment_account_id' => $account_id,
			'allowed_methods' => json_encode(['pix']),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/configuracoes-pagamento/editar/' . $config_id, [
			'name' => '',
			'environment' => 'sandbox',
			'allowed_methods' => ['pix'],
		]);

		$response->assertOk();
		$response->assertSee('Editar Configuração');
		$response->assertDontSee('id="config-description"');
	}

	/**
	 * Test that admin can update payment configuration successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_update_payment_configuration_successfully(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$credential_id = $this->haveInDatabase('payment_credentials', [
			'provider_id' => $provider_id,
			'name' => 'Credencial Update',
			'environment' => 'sandbox',
			'api_key_encrypted' => base64_encode(str_repeat('a', 32)),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$account_id = $this->haveInDatabase('payment_accounts', [
			'provider_id' => $provider_id,
			'credential_id' => $credential_id,
			'name' => 'Conta Update',
			'environment' => 'sandbox',
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$initial_name = 'Config Original ' . time();
		$config_id = $this->haveInDatabase('payment_configurations', [
			'name' => $initial_name,
			'payment_account_id' => $account_id,
			'allowed_methods' => json_encode(['pix']),
			'description' => 'Descrição inicial',
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$new_name = 'Config Atualizada ' . time();
		$response = $this->actingAsAdmin()->post('admin/configuracoes-pagamento/editar/' . $config_id, [
			'name' => $new_name,
			'environment' => 'production',
			'allowed_methods' => ['pix', 'boleto'],
			'is_active' => '0',
		]);

		$response->assertRedirect('admin/configuracoes-pagamento');
		$this->seeInDatabase('payment_configurations', [
			'id' => $config_id,
			'name' => $new_name,
			'is_active' => 0,
		]);
	}
}
