<?php

namespace tests\feature\admin\courses;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for course update in admin panel.
 */
class UpdateFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Edit ' . time(),
				'slug' => 'cat-edit-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Para Editar ' . time(),
			'slug' => 'curso-edit-' . time() . rand(100, 999),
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
		$response = $this->get('admin/cursos/' . $course_id . '/editar');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access edit course form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_update_course(): void
	{
		$course_id = $this->createCourse();
		$response = $this->actingAsStudent()->get('admin/cursos/' . $course_id . '/editar');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view edit course form through both route aliases.
	 *
	 * @return void
	 */
	public function test_admin_can_view_edit_course_form(): void
	{
		$course_id = $this->createCourse();

		$response_1 = $this->actingAsAdmin()->get('admin/cursos/' . $course_id . '/editar');
		$response_1->assertOk();
		$response_1->assertSee('Editar Curso');

		$response_2 = $this->actingAsAdmin()->get('admin/cursos/editar/' . $course_id);
		$response_2->assertOk();
		$response_2->assertSee('Editar Curso');
	}

	/**
	 * Test validation failure when title is missing on update.
	 *
	 * @return void
	 */
	public function test_update_course_fails_when_title_is_missing(): void
	{
		$course_id = $this->createCourse();
		$course = $this->db->where('id', $course_id)->get('courses')->row_array();

		$response = $this->actingAsAdmin()->post('admin/cursos/' . $course_id . '/editar', [
			'title' => '',
			'category_id' => $course['category_id'],
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'is_free' => '1',
		]);

		$response->assertOk();
		$response->assertSee('Editar Curso');
	}

	/**
	 * Test that admin can update course successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_update_course_successfully(): void
	{
		$course_id = $this->createCourse();
		$course = $this->db->where('id', $course_id)->get('courses')->row_array();

		$updated_title = 'Curso Atualizado ' . time();
		$updated_slug = 'curso-atualizado-' . time();

		$response = $this->actingAsAdmin()->post('admin/cursos/' . $course_id . '/editar', [
			'title' => $updated_title,
			'slug' => $updated_slug,
			'category_id' => $course['category_id'],
			'status' => 'inactive',
			'access_period_type' => 'lifetime',
			'is_free' => '1',
			'workload_in_hours' => '45',
			'short_description' => 'Resumo atualizado',
			'description' => 'Descrição atualizada',
		]);

		$response->assertRedirect('admin/cursos');
		$this->seeInDatabase('courses', [
			'id' => $course_id,
			'title' => $updated_title,
			'status' => 'inactive',
		]);
	}
}
