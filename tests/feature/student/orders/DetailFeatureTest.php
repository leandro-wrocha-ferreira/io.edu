<?php

namespace tests\feature\student\orders;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student order detail page.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class DetailFeatureTest extends FeatureTestCase
{
	/**
	 * Test that student can view their own order detail page.
	 *
	 * @return void
	 */
	public function test_student_can_view_own_order_detail(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Ord ' . time(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Pedido',
			'status' => 'active',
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
			'name' => 'Aluno Pedido',
			'email' => 'pedido.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$order_id = $this->haveInDatabase('orders', [
			'reference_id' => 'ORD-FEAT-' . uniqid(),
			'idempotency_key' => 'idem-feat-' . uniqid(),
			'user_id' => $student_id,
			'course_id' => $course_id,
			'product_id' => $product_id,
			'billing_model' => 'free',
			'payment_method' => 'free',
			'installments' => 1,
			'amount_in_cents' => 0,
			'currency' => 'BRL',
			'status' => 'paid',
			'commercial_snapshot' => json_encode(['course_title' => 'Curso Pedido']),
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])->get('aluno/pedidos/' . $order_id);

		$response->assertOk();
		$response->assertSee('Curso Pedido');
	}
}
