<?php

namespace tests\feature\public\courses;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for public course detail landing page.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class DetailFeatureTest extends FeatureTestCase
{
	/**
	 * Test that GET /cursos/detalhes/{id} renders landing page for valid active course.
	 *
	 * @return void
	 */
	public function test_course_detail_landing_page_renders_successfully(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Categoria Landing ' . time(),
			'status' => 'active',
		]);

		$title = 'Curso Público ' . time();

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => $title,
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

		$response = $this->get('cursos/detalhes/' . $course_id);

		$response->assertOk();
		$response->assertSee($title);
	}

	/**
	 * Test that paid course detail renders formatted BRL price and buy/enroll button.
	 *
	 * @return void
	 */
	public function test_paid_course_detail_renders_price_and_enroll_button(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Categoria Pago ' . time(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Pago Detalhes',
			'status' => 'active',
			'is_available_for_sale' => 1,
			'access_period_type' => 'lifetime',
		]);
		$this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 0,
			'price_in_cents' => 19900,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 3,
			'payment_methods' => json_encode(['pix', 'credit_card']),
		]);

		$response = $this->get('cursos/detalhes/' . $course_id);

		$response->assertOk();
		$response->assertSee('R$ 199,00');
		$response->assertSee(urlencode('aluno/checkout/' . $course_id));
		$response->assertSee('Entrar para Matricular-se');

		$logged_response = $this->actingAsStudent()->get('cursos/detalhes/' . $course_id);
		$logged_response->assertOk();
		$logged_response->assertSee('aluno/checkout/' . $course_id);
		$logged_response->assertSee('Matricular-se Agora');
	}

	/**
	 * Test that accessing nonexistent course detail returns 404.
	 *
	 * @return void
	 */
	public function test_nonexistent_course_detail_returns_404(): void
	{
		$response = $this->withHeader('X-App-Json', 'application/json')->get('cursos/detalhes/999999');

		$response->assertStatus(404);
	}
}
