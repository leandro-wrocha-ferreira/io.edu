<?php

namespace tests\feature\admin\lessons;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for lesson deletion endpoint.
 */
class DeleteFeatureTest extends FeatureTestCase
{
	/**
	 * Helper to create a lesson.
	 *
	 * @return int Lesson ID
	 */
	private function createLesson(): int
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Del Les ' . time(),
				'slug' => 'cat-del-les-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Del Les ' . time(),
			'slug' => 'curso-del-les-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Del Lessons',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula to Delete',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);
	}

	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/cursos/aulas/excluir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot delete lessons and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_delete_lesson(): void
	{
		$response = $this->actingAsStudent()->get('admin/cursos/aulas/excluir/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can delete lesson via HTTP request.
	 *
	 * @return void
	 */
	public function test_admin_can_delete_lesson_via_http(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->get("admin/cursos/aulas/excluir/{$lesson_id}");

		$response->assertRedirect('admin/cursos');
		$response->assertSessionHas('success', 'Aula excluída com sucesso!');

		$this->seeSoftDeletedInDatabase('course_lessons', ['id' => $lesson_id]);
	}

	/**
	 * Test that admin can delete lesson via AJAX request.
	 *
	 * @return void
	 */
	public function test_admin_can_delete_lesson_via_ajax(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->post("admin/cursos/aulas/excluir/{$lesson_id}", [], [
			'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
		]);

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
			'message' => 'Aula excluída com sucesso!',
		]);

		$this->seeSoftDeletedInDatabase('course_lessons', ['id' => $lesson_id]);
	}
}
