<?php

namespace tests\feature\admin\payment_configurations;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for payment configuration deletion route.
 */
class DeleteFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/configuracoes-pagamento/excluir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot delete payment configuration and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_delete_payment_configuration(): void
	{
		$response = $this->actingAsStudent()->get('admin/configuracoes-pagamento/excluir/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can delete a payment configuration successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_delete_payment_configuration_successfully(): void
	{
		$provider_id = (int) $this->grabFromDatabase('payment_providers', 'id', ['is_active' => 1]);

		$credential_id = $this->haveInDatabase('payment_credentials', [
			'provider_id' => $provider_id,
			'name' => 'Credencial Delete',
			'environment' => 'sandbox',
			'api_key_encrypted' => base64_encode(str_repeat('a', 32)),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$account_id = $this->haveInDatabase('payment_accounts', [
			'provider_id' => $provider_id,
			'credential_id' => $credential_id,
			'name' => 'Conta Delete',
			'environment' => 'sandbox',
			'status' => 'active',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$config_id = $this->haveInDatabase('payment_configurations', [
			'name' => 'Config Para Deletar ' . time(),
			'payment_account_id' => $account_id,
			'allowed_methods' => json_encode(['pix']),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/configuracoes-pagamento/excluir/' . $config_id);

		$response->assertRedirect('admin/configuracoes-pagamento');
		$this->seeSoftDeletedInDatabase('payment_configurations', ['id' => $config_id]);
	}
}
