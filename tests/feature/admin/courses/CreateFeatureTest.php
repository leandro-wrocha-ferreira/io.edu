<?php

namespace tests\feature\admin\courses;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for course creation in admin panel.
 */
class CreateFeatureTest extends FeatureTestCase
{
	/**
	 * Helper to get or create a category.
	 *
	 * @return int
	 */
	private function getOrCreateCategoryId(): int
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			return $this->haveInDatabase('categories', [
				'name' => 'Categoria Curso Teste ' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		}
		return (int) $category['id'];
	}

	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/cursos/novo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access create course and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_create_course(): void
	{
		$response = $this->actingAsStudent()->get('admin/cursos/novo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view create course form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_create_course_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/cursos/novo');

		$response->assertOk();
		$response->assertSee('Novo Curso');
		$response->assertDontSee('id="course-slug"');
		$response->assertDontSee('Estrutura Curricular');
	}

	/**
	 * Test validation failure when title is missing.
	 *
	 * @return void
	 */
	public function test_create_course_fails_when_title_is_missing(): void
	{
		$category_id = $this->getOrCreateCategoryId();

		$response = $this->actingAsAdmin()->post('admin/cursos/novo', [
			'title' => '',
			'category_id' => $category_id,
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'is_free' => '1',
		]);

		$response->assertOk();
		$response->assertSee('Novo Curso');
		$response->assertDontSee('id="course-slug"');
		$response->assertDontSee('Estrutura Curricular');
	}

	/**
	 * Test validation failure when title is shorter than 3 characters.
	 *
	 * @return void
	 */
	public function test_create_course_fails_when_title_is_too_short(): void
	{
		$category_id = $this->getOrCreateCategoryId();

		$response = $this->actingAsAdmin()->post('admin/cursos/novo', [
			'title' => 'AB',
			'category_id' => $category_id,
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'is_free' => '1',
		]);

		$response->assertOk();
		$response->assertSee('Novo Curso');
		$response->assertDontSee('id="course-slug"');
		$response->assertDontSee('Estrutura Curricular');
	}

	/**
	 * Test validation failure when category is missing.
	 *
	 * @return void
	 */
	public function test_create_course_fails_when_category_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/cursos/novo', [
			'title' => 'Curso Sem Categoria',
			'category_id' => '',
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'is_free' => '1',
		]);

		$response->assertOk();
		$response->assertSee('Novo Curso');
		$response->assertDontSee('id="course-slug"');
		$response->assertDontSee('Estrutura Curricular');
	}

	/**
	 * Test validation failure when access_period_type is limited_time but access_days is missing.
	 *
	 * @return void
	 */
	public function test_create_course_fails_when_access_days_is_missing_for_limited_period(): void
	{
		$category_id = $this->getOrCreateCategoryId();

		$response = $this->actingAsAdmin()->post('admin/cursos/novo', [
			'title' => 'Curso Prazo Determinado',
			'category_id' => $category_id,
			'status' => 'active',
			'access_period_type' => 'limited_time',
			'access_days' => '',
			'is_free' => '1',
		]);

		$response->assertOk();
		$response->assertSee('Novo Curso');
		$response->assertDontSee('id="course-slug"');
		$response->assertDontSee('Estrutura Curricular');
	}

	/**
	 * Test validation failure when course is paid but price is missing.
	 *
	 * @return void
	 */
	public function test_create_course_fails_when_paid_course_missing_price(): void
	{
		$category_id = $this->getOrCreateCategoryId();

		$response = $this->actingAsAdmin()->post('admin/cursos/novo', [
			'title' => 'Curso Pago Sem Preco',
			'category_id' => $category_id,
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'is_free' => '0',
			'price' => '',
			'billing_model' => 'one_time',
			'max_installments' => '1',
		]);

		$response->assertOk();
		$response->assertSee('Novo Curso');
		$response->assertDontSee('id="course-slug"');
		$response->assertDontSee('Estrutura Curricular');
	}

	/**
	 * Test that admin can create a free course successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_create_free_course_successfully(): void
	{
		$category_id = $this->getOrCreateCategoryId();
		$title = 'Curso Gratuito ' . time();

		$response = $this->actingAsAdmin()->post('admin/cursos/novo', [
			'title' => $title,
			'category_id' => $category_id,
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'is_free' => '1',
			'workload_in_hours' => '40',
			'short_description' => 'Resumo do curso gratuito',
			'description' => 'Ementa completa do curso gratuito',
			'is_available_for_sale' => '1',
		]);

		$response->assertRedirect('admin/cursos');
		$this->seeInDatabase('courses', ['title' => $title]);
	}

	/**
	 * Test validation failure when paid course is missing payment_configuration_id or cost_center_id.
	 *
	 * @return void
	 */
	public function test_create_course_fails_when_paid_course_missing_cost_center_or_payment_config(): void
	{
		$category_id = $this->getOrCreateCategoryId();

		$response = $this->actingAsAdmin()->post('admin/cursos/novo', [
			'title' => 'Curso Pago Sem Centro',
			'category_id' => $category_id,
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'is_free' => '0',
			'price' => '199,00',
			'billing_model' => 'one_time',
			'max_installments' => '1',
			'payment_methods' => ['pix'],
			'payment_configuration_id' => '',
			'cost_center_id' => '',
		]);

		$response->assertOk();
		$response->assertSee('Novo Curso');
	}
}
