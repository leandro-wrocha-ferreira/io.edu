<?php

namespace tests\feature\student\cart;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for clearing all items from the student shopping cart.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ClearFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/carrinho/limpar');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can clear entire cart and be redirected to cart page.
	 *
	 * @return void
	 */
	public function test_student_can_clear_cart(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Clear ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Limpar',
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
			'name' => 'Aluno Limpar',
			'email' => 'cart.clear.' . uniqid() . '@ioedu.com.br',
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

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->post('aluno/carrinho/limpar');

		$response->assertRedirect('aluno/carrinho');
		$this->dontSeeInDatabase('cart_items', ['cart_id' => $cart_id]);
	}
}
