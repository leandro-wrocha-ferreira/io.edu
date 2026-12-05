<?php

namespace tests\feature\student\cart;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for adding courses to the student shopping cart.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class AddFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login on add.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/carrinho/adicionar', ['course_id' => 1]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can add course via form POST and auto-select single open class.
	 *
	 * @return void
	 */
	public function test_student_can_add_course_via_post_and_auto_select_single_class(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Add ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Add Carrinho',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 1,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode([]),
		]);
		$class_id = $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Única',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Add',
			'email' => 'cart.add.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->post('aluno/carrinho/adicionar', ['course_id' => $course_id]);

		$response->assertRedirect('aluno/carrinho');
		$this->seeInDatabase('carts', ['user_id' => $student_id, 'status' => 'active']);
		$this->seeInDatabase('cart_items', ['course_id' => $course_id, 'class_id' => $class_id]);
	}

	/**
	 * Test that student can add course via AJAX JSON endpoint and receives updated count.
	 *
	 * @return void
	 */
	public function test_student_can_add_course_via_json(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Add JSON ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Add JSON',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 1,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode([]),
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Add JSON',
			'email' => 'cart.addjson.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->postJson('aluno/carrinho/adicionar', ['course_id' => $course_id]);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
			'cart_count' => 1,
		]);
	}

	/**
	 * Test that adding invalid course payload via JSON returns 422 validation error.
	 *
	 * @return void
	 */
	public function test_add_invalid_course_returns_validation_error(): void
	{
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Invalid Add',
			'email' => 'cart.invalid.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->postJson('aluno/carrinho/adicionar', ['course_id' => 0]);

		$response->assertStatus(422);
	}

	/**
	 * Test that adding an already enrolled course returns 409 Conflict.
	 *
	 * @return void
	 */
	public function test_adding_already_enrolled_course_returns_conflict(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Conflict ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Já Matriculado',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 1,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode([]),
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Matriculado',
			'email' => 'cart.enrolled.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$this->haveInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $course_id,
			'origin' => 'free',
			'status' => 'active',
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->postJson('aluno/carrinho/adicionar', ['course_id' => $course_id]);

		$response->assertStatus(409);
	}
}
