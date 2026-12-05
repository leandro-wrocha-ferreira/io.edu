<?php

namespace tests\feature\student\cart;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for updating selected class on a cart item.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class UpdateClassFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/carrinho/atualizar-turma', [
			'course_id' => 1,
			'class_id' => 2,
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can update class selection for a cart item via JSON.
	 *
	 * @return void
	 */
	public function test_student_can_update_cart_item_class(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Turma ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Troca Turma',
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
		$class_one_id = $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma A',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
		]);
		$class_two_id = $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma B',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Turma',
			'email' => 'cart.class.' . uniqid() . '@ioedu.com.br',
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
			'class_id' => $class_one_id,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->postJson('aluno/carrinho/atualizar-turma', [
				'course_id' => $course_id,
				'class_id' => $class_two_id,
			]);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
			'course_id' => $course_id,
			'class_id' => $class_two_id,
		]);
		$this->seeInDatabase('cart_items', [
			'cart_id' => $cart_id,
			'course_id' => $course_id,
			'class_id' => $class_two_id,
		]);
	}

	/**
	 * Test that selecting a non-open class returns 422 validation error.
	 *
	 * @return void
	 */
	public function test_updating_to_closed_class_returns_validation_error(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Turma Fechada ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Turma Fechada',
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
		$closed_class_id = $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Encerrada',
			'status' => 'completed',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Turma Fechada',
			'email' => 'cart.closedclass.' . uniqid() . '@ioedu.com.br',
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
			->postJson('aluno/carrinho/atualizar-turma', [
				'course_id' => $course_id,
				'class_id' => $closed_class_id,
			]);

		$response->assertStatus(422);
	}
}
