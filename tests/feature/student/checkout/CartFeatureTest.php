<?php

namespace tests\feature\student\checkout;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for consolidated shopping cart checkout (aluno/checkout).
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CartFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/checkout');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that non-student non-admin role receives 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_non_student_role_receives_403_forbidden(): void
	{
		$response = $this->actingAs([
			'user_id' => 9999,
			'user_name' => 'Docente',
			'user_email' => 'docente@ioedu.com.br',
			'user_role' => 'teacher',
			'logged_in' => true,
		])->get('aluno/checkout');

		$response->assertStatus(403);
	}

	/**
	 * Test that empty cart redirects back to aluno/carrinho on GET.
	 *
	 * @return void
	 */
	public function test_empty_cart_redirects_to_cart_page(): void
	{
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Vazio Checkout',
			'email' => 'cart.checkout.empty.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])->get('aluno/checkout');

		$response->assertRedirect('aluno/carrinho');
	}

	/**
	 * Test that student can complete free multi-course consolidated cart checkout and view order detail.
	 *
	 * @return void
	 */
	public function test_student_can_complete_free_multi_course_cart_checkout(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Batch Free ' . uniqid(),
			'status' => 'active',
		]);
		$course_one_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Cart Um',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$product_one_id = $this->haveInDatabase('products', [
			'course_id' => $course_one_id,
			'is_free' => 1,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode([]),
		]);
		$course_two_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Cart Dois',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$product_two_id = $this->haveInDatabase('products', [
			'course_id' => $course_two_id,
			'is_free' => 1,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode([]),
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Free Batch',
			'email' => 'cart.freebatch.' . uniqid() . '@ioedu.com.br',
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
		]);
		$this->haveInDatabase('cart_items', [
			'cart_id' => $cart_id,
			'course_id' => $course_two_id,
			'product_id' => $product_two_id,
		]);

		$this->actingAsStudent(['user_id' => $student_id]);
		$get_response = $this->get('aluno/checkout');
		$get_response->assertOk();
		$get_response->assertSee('Finalizar Matrícula');
		$get_response->assertSee('Curso Cart Um');
		$get_response->assertSee('Curso Cart Dois');

		$post_response = $this->post('aluno/checkout', [
			'idempotency_key' => 'feat-cart-free-' . uniqid(),
			'has_paid_items' => '0',
		]);

		$post_response->assertRedirect('aluno/pedidos/');

		$this->seeInDatabase('carts', [
			'id' => $cart_id,
			'status' => 'converted',
		]);

		$order_id = (int) $this->grabFromDatabase('orders', 'id', [
			'cart_id' => $cart_id,
			'user_id' => $student_id,
			'status' => 'paid',
		]);

		$this->seeInDatabase('order_items', [
			'order_id' => $order_id,
			'course_id' => $course_one_id,
		]);
		$this->seeInDatabase('order_items', [
			'order_id' => $order_id,
			'course_id' => $course_two_id,
		]);
		$this->seeInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $course_one_id,
			'order_id' => $order_id,
			'status' => 'active',
		]);
		$this->seeInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $course_two_id,
			'order_id' => $order_id,
			'status' => 'active',
		]);

		$detail_response = $this->get('aluno/pedidos/' . $order_id);
		$detail_response->assertOk();
		$detail_response->assertSee('Curso Cart Um');
		$detail_response->assertSee('Curso Cart Dois');

		$orders_index_response = $this->get('aluno/pedidos');
		$orders_index_response->assertOk();
		$orders_index_response->assertSee('(+ 1 curso)');
	}

	/**
	 * Test that consolidated checkout blocks enrollment when a multi-class course lacks selected class.
	 *
	 * @return void
	 */
	public function test_cart_checkout_blocks_missing_required_class_selection(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Sem Turma ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Multiturma',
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
		$this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Alpha',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
		]);
		$this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Beta',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Sem Turma',
			'email' => 'cart.noclass.' . uniqid() . '@ioedu.com.br',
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
			'class_id' => null,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])->post('aluno/checkout', [
			'idempotency_key' => 'feat-missing-class-' . uniqid(),
			'has_paid_items' => '0',
		]);

		$response->assertRedirect();
		$this->seeInDatabase('carts', [
			'id' => $cart_id,
			'status' => 'active',
		]);
		$this->dontSeeInDatabase('orders', [
			'cart_id' => $cart_id,
		]);
	}

	/**
	 * Test that paid cart checkout validates required payment fields on POST.
	 *
	 * @return void
	 */
	public function test_cart_checkout_validates_required_payment_fields_for_paid_cart(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Paid Val ' . uniqid(),
			'status' => 'active',
		]);
		$provider_id = $this->haveInDatabase('payment_providers', [
			'name' => 'Asaas Cart Val ' . uniqid(),
			'slug' => 'asaas_cart_' . uniqid(),
			'supported_methods' => json_encode(['pix']),
			'is_active' => 1,
		]);
		$credential_id = $this->haveInDatabase('payment_credentials', [
			'provider_id' => $provider_id,
			'name' => 'Cred Cart Val',
			'environment' => 'sandbox',
			'api_key_encrypted' => 'enc_key',
			'is_active' => 1,
		]);
		$account_id = $this->haveInDatabase('payment_accounts', [
			'provider_id' => $provider_id,
			'credential_id' => $credential_id,
			'name' => 'Acc Cart Val',
			'environment' => 'sandbox',
			'status' => 'active',
		]);
		$config_id = $this->haveInDatabase('payment_configurations', [
			'name' => 'Config PIX Cart Val',
			'payment_account_id' => $account_id,
			'allowed_methods' => json_encode(['pix']),
			'is_active' => 1,
		]);
		$cost_center_id = $this->haveInDatabase('cost_centers', [
			'name' => 'Centro Paid Val ' . uniqid(),
			'is_active' => 1,
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Pago Val',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$product_id = $this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 0,
			'price_in_cents' => 19900,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode(['pix']),
			'payment_configuration_id' => $config_id,
			'cost_center_id' => $cost_center_id,
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Paid Val',
			'email' => 'cart.paidval.' . uniqid() . '@ioedu.com.br',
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

		$response = $this->actingAsStudent(['user_id' => $student_id])->post('aluno/checkout', [
			'idempotency_key' => '',
			'has_paid_items' => '1',
		]);

		$response->assertOk();
		$response->assertSee('edu-alert-danger');
	}
}
