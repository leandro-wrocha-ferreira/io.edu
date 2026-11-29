<?php

namespace tests\feature\admin\courses;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin course curriculum content view.
 */
class ContentFeatureTest extends FeatureTestCase
{
	/**
	 * Helper to create a course.
	 *
	 * @return int
	 */
	private function createCourse(): int
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Content ' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Conteudo ' . time(),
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

		return $course_id;
	}

	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$course_id = $this->createCourse();
		$response = $this->get('admin/cursos/' . $course_id . '/conteudo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access course content and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_course_content(): void
	{
		$course_id = $this->createCourse();
		$response = $this->actingAsStudent()->get('admin/cursos/' . $course_id . '/conteudo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view course curriculum content page through both routes.
	 *
	 * @return void
	 */
	public function test_admin_can_view_course_content(): void
	{
		$course_id = $this->createCourse();

		$response_1 = $this->actingAsAdmin()->get('admin/cursos/' . $course_id . '/conteudo');
		$response_1->assertOk();
		$response_1->assertSee('Visão Geral');
		$response_1->assertSee('Estrutura Curricular');
		$response_1->assertDontSee('Conteúdo Curricular (Hierarquia)');
		$response_1->assertDontSee('admin/avaliacoes" class="edu-nav-tab"');

		$response_2 = $this->actingAsAdmin()->get('admin/cursos/' . $course_id . '/modulos');
		$response_2->assertOk();
	}
}
