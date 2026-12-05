<?php

namespace tests\feature\student\cart;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student shopping cart index page.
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
		$response = $this->get('aluno/carrinho');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can view empty cart page cleanly.
	 *
	 * @return void
	 */
	public function test_student_can_view_empty_cart(): void
	{
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Carrinho Vazio',
			'email' => 'cart.empty.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])->get('aluno/carrinho');

		$response->assertOk();
		$response->assertSee('Meu Carrinho');
		$response->assertSee('Seu carrinho está vazio');
	}

	/**
	 * Test that cart page shows incompatibility warning and open class selector when applicable.
	 *
	 * @return void
	 */
	public function test_student_sees_class_selector_and_payment_incompatibility_warning(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Carrinho ' . uniqid(),
			'status' => 'active',
		]);
		$provider_id = $this->haveInDatabase('payment_providers', [
			'name' => 'Asaas Test ' . uniqid(),
			'slug' => 'asaas_test_' . uniqid(),
			'supported_methods' => json_encode(['pix', 'boleto', 'credit_card']),
			'is_active' => 1,
		]);
		$credential_id = $this->haveInDatabase('payment_credentials', [
			'provider_id' => $provider_id,
			'name' => 'Cred Test',
			'environment' => 'sandbox',
			'api_key_encrypted' => 'enc_key',
			'is_active' => 1,
		]);
		$account_id = $this->haveInDatabase('payment_accounts', [
			'provider_id' => $provider_id,
			'credential_id' => $credential_id,
			'name' => 'Acc Test',
			'environment' => 'sandbox',
			'status' => 'active',
		]);
		$pix_config_id = $this->haveInDatabase('payment_configurations', [
			'name' => 'Config PIX Only',
			'payment_account_id' => $account_id,
			'allowed_methods' => json_encode(['pix']),
			'is_active' => 1,
		]);
		$boleto_config_id = $this->haveInDatabase('payment_configurations', [
			'name' => 'Config Boleto Only',
			'payment_account_id' => $account_id,
			'allowed_methods' => json_encode(['boleto']),
			'is_active' => 1,
		]);
		$cost_center_id = $this->haveInDatabase('cost_centers', [
			'name' => 'Centro Carrinho ' . uniqid(),
			'is_active' => 1,
		]);

		$course_one_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Somente PIX',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$product_one_id = $this->haveInDatabase('products', [
			'course_id' => $course_one_id,
			'is_free' => 0,
			'price_in_cents' => 10000,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode(['pix']),
			'payment_configuration_id' => $pix_config_id,
			'cost_center_id' => $cost_center_id,
		]);
		$this->haveInDatabase('course_classes', [
			'course_id' => $course_one_id,
			'name' => 'Turma Manhã',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
		]);
		$this->haveInDatabase('course_classes', [
			'course_id' => $course_one_id,
			'name' => 'Turma Noite',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
		]);

		$course_two_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Somente Boleto',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$product_two_id = $this->haveInDatabase('products', [
			'course_id' => $course_two_id,
			'is_free' => 0,
			'price_in_cents' => 15000,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode(['boleto']),
			'payment_configuration_id' => $boleto_config_id,
			'cost_center_id' => $cost_center_id,
		]);

		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Itens',
			'email' => 'cart.items.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$cart_id = $this->haveInDatabase('carts', [
			'user_id' => $student_id,
			'status' => 'active',
		]);
		$this->haveInDatabase('cart_items', [
			'cart_id' => $cart_id,
			'course_id' => $course_one_id,
			'product_id' => $product_one_id,
			'class_id' => null,
		]);
		$this->haveInDatabase('cart_items', [
			'cart_id' => $cart_id,
			'course_id' => $course_two_id,
			'product_id' => $product_two_id,
			'class_id' => null,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])->get('aluno/carrinho');

		$response->assertOk();
		$response->assertSee('Curso Somente PIX');
		$response->assertSee('Curso Somente Boleto');
		$response->assertSee('Selecione uma turma');
		$response->assertSee('Métodos de pagamento incompatíveis');
	}

	/**
	 * Test that student can retrieve cart context as JSON payload.
	 *
	 * @return void
	 */
	public function test_student_can_get_cart_context_json(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat JSON ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Carrinho JSON',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$product_id = $this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 1,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode([]),
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno JSON',
			'email' => 'cart.json.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$cart_id = $this->haveInDatabase('carts', [
			'user_id' => $student_id,
			'status' => 'active',
		]);
		$this->haveInDatabase('cart_items', [
			'cart_id' => $cart_id,
			'course_id' => $course_id,
			'product_id' => $product_id,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])->getJson('aluno/carrinho');

		$response->assertOk();
		$response->assertJson([
			'total_items' => 1,
			'subtotal_in_cents' => 0,
			'currency' => 'BRL',
		]);
	}
}
