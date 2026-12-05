<?php

namespace tests\feature\public\courses;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for public course catalog listing.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ListFeatureTest extends FeatureTestCase
{
	/**
	 * Test that GET / (home) renders the public catalog.
	 *
	 * @return void
	 */
	public function test_home_page_renders_catalog_successfully(): void
	{
		$response = $this->get('/');

		$response->assertOk();
		$response->assertSee('Catálogo de Cursos');
	}

	/**
	 * Test that GET /cursos renders the public catalog.
	 *
	 * @return void
	 */
	public function test_courses_route_renders_catalog_successfully(): void
	{
		$response = $this->get('cursos');

		$response->assertOk();
		$response->assertSee('Catálogo de Cursos');
	}

	/**
	 * Test catalog filtering by search term.
	 *
	 * @return void
	 */
	public function test_catalog_can_be_filtered_by_search_query(): void
	{
		$response = $this->get('cursos', ['busca' => 'PHP']);

		$response->assertOk();
		$response->assertSee('Catálogo de Cursos');
	}

	/**
	 * Test catalog renders paid course price, buy CTA, and hides empty categories.
	 *
	 * @return void
	 */
	public function test_catalog_renders_paid_course_and_hides_empty_categories(): void
	{
		$active_cat_name = 'Cat Ativa ' . uniqid();
		$empty_cat_name = 'Cat Vazia ' . uniqid();
		$active_cat_id = $this->haveInDatabase('categories', ['name' => $active_cat_name, 'status' => 'active']);
		$this->haveInDatabase('categories', ['name' => $empty_cat_name, 'status' => 'active']);

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $active_cat_id,
			'title' => 'Curso Pago Catálogo',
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

		$response = $this->get('cursos');

		$response->assertOk();
		$response->assertSee('Curso Pago Catálogo');
		$response->assertSee('R$ 199,00');
		$response->assertSee('Comprar');
		$response->assertSee($active_cat_name);
		$response->assertDontSee($empty_cat_name);
	}
}
