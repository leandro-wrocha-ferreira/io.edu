<?php

namespace tests\feature\student\checkout;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student checkout flow.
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
		$response = $this->get('aluno/checkout/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can view checkout and complete free enrollment with snapshot.
	 *
	 * @return void
	 */
	public function test_student_can_complete_free_checkout(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Checkout ' . time(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Checkout Grátis',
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
			'name' => 'Aluno Checkout',
			'email' => 'checkout.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$this->actingAsStudent(['user_id' => $student_id]);
		$get_response = $this->get('aluno/checkout/' . $course_id);
		$get_response->assertOk();
		$get_response->assertSee('Finalizar Matrícula');

		$post_response = $this->post('aluno/checkout/' . $course_id, [
			'idempotency_key' => 'feat-idem-' . uniqid(),
			'is_free' => '1',
		]);

		$post_response->assertRedirect();
	}

	/**
	 * Test that checkout displays validation errors when required fields are missing.
	 *
	 * @return void
	 */
	public function test_checkout_displays_validation_errors_when_required_fields_are_missing(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Val ' . time(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Validação',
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
			'name' => 'Aluno Validação',
			'email' => 'validacao.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$this->actingAsStudent(['user_id' => $student_id]);
		$post_response = $this->post('aluno/checkout/' . $course_id, [
			'idempotency_key' => '',
			'is_free' => '1',
		]);

		$post_response->assertOk();
		$post_response->assertSee('edu-alert-danger');
	}

	/**
	 * Test that student layout renders session error flashdata alert.
	 *
	 * @return void
	 */
	public function test_checkout_displays_session_error_flashdata(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Flash ' . time(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Flash Error',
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
			'name' => 'Aluno Flash',
			'email' => 'flash.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$this->actingAsStudent([
			'user_id' => $student_id,
			'error' => 'Falha na comunicação com o gateway de pagamento.',
			'__ci_vars' => ['error' => 'new'],
		]);
		$get_response = $this->get('aluno/checkout/' . $course_id);

		$get_response->assertOk();
		$get_response->assertSee('edu-alert-danger');
		$get_response->assertSee('Falha na comunicação com o gateway de pagamento.');
	}
}
