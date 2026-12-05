<?php

namespace tests\feature\student\cart;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for removing an item from the student shopping cart.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class RemoveFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/carrinho/remover/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can remove a single course from cart via AJAX JSON.
	 *
	 * @return void
	 */
	public function test_student_can_remove_single_item_via_json(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Remove ' . uniqid(),
			'status' => 'active',
		]);
		$course_one_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Fica',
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
			'title' => 'Curso Sai',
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
			'name' => 'Aluno Remove',
			'email' => 'cart.remove.' . uniqid() . '@ioedu.com.br',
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

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->postJson('aluno/carrinho/remover/' . $course_two_id);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
			'cart_count' => 1,
		]);
		$this->dontSeeInDatabase('cart_items', ['cart_id' => $cart_id, 'course_id' => $course_two_id]);
		$this->seeInDatabase('cart_items', ['cart_id' => $cart_id, 'course_id' => $course_one_id]);
	}
}
