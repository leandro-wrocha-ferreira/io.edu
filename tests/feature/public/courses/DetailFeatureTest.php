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
	 * Test that GET /cursos/detalhes/{slug} renders landing page for valid course.
	 *
	 * @return void
	 */
	public function test_course_detail_landing_page_renders_successfully(): void
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Landing ' . time(),
				'slug' => 'cat-landing-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$slug = 'curso-publico-' . time();
		$title = 'Curso Público ' . time();

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => $title,
			'slug' => $slug,
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 1,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->get('cursos/detalhes/' . $slug);

		$response->assertOk();
		$response->assertSee('Desenvolvimento Web Moderno');
	}

	/**
	 * Test that accessing course detail with default or custom slug renders successfully.
	 *
	 * @return void
	 */
	public function test_course_detail_with_custom_slug_renders_page(): void
	{
		$response = $this->get('cursos/detalhes/outro-slug-' . time());

		$response->assertOk();
		$response->assertSee('Desenvolvimento Web Moderno');
	}
}
