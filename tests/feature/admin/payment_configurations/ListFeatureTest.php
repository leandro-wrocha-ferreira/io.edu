<?php

namespace tests\feature\admin\payment_configurations;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for payment configurations listing and datatables endpoint.
 */
class ListFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/configuracoes-pagamento');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access payment configurations and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_payment_configurations(): void
	{
		$response = $this->actingAsStudent()->get('admin/configuracoes-pagamento');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can access payment configurations index view.
	 *
	 * @return void
	 */
	public function test_admin_can_access_payment_configurations_index(): void
	{
		$response = $this->actingAsAdmin()->get('admin/configuracoes-pagamento');

		$response->assertOk();
		$response->assertSee('Configurações de Pagamento');
	}

	/**
	 * Test that admin can fetch payment configurations datatables ajax data.
	 *
	 * @return void
	 */
	public function test_admin_can_fetch_payment_configurations_ajax_data(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$credential_id = $this->haveInDatabase('payment_credentials', [
			'provider_id' => $provider_id,
			'name' => 'Credencial AJAX',
			'environment' => 'sandbox',
			'api_key_encrypted' => base64_encode(str_repeat('a', 32)),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$account_id = $this->haveInDatabase('payment_accounts', [
			'provider_id' => $provider_id,
			'credential_id' => $credential_id,
			'name' => 'Conta AJAX',
			'environment' => 'sandbox',
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$this->haveInDatabase('payment_configurations', [
			'name' => 'Config AJAX ' . time(),
			'payment_account_id' => $account_id,
			'allowed_methods' => json_encode(['pix', 'credit_card']),
			'description' => 'Configuração para teste ajax',
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/configuracoes-pagamento/dados?draw=1&start=0&length=10');

		$response->assertOk();
		$response->assertJson([
			'draw' => 1,
		]);
	}
}
