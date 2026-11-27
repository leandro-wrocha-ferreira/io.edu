<?php

namespace tests\feature\admin\lessons;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for lesson reordering endpoint.
 */
class ReorderFeatureTest extends FeatureTestCase
{
	/**
	 * Helper to create a course and module.
	 *
	 * @return int Module ID
	 */
	private function createModule(): int
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Reorder Les ' . time(),
				'slug' => 'cat-reorder-les-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Reorder Les ' . time(),
			'slug' => 'curso-reorder-les-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Reorder Lessons',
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
		$response = $this->post('admin/cursos/aulas/reordenar', [
			'module_id' => 1,
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot reorder lessons and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_reorder_lessons(): void
	{
		$response = $this->actingAsStudent()->post('admin/cursos/aulas/reordenar', [
			'module_id' => 1,
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test validation failure when module_id is missing.
	 *
	 * @return void
	 */
	public function test_reorder_lessons_fails_when_module_id_is_missing(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/cursos/aulas/reordenar', [
			'module_id' => '',
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test validation failure when module_id is invalid.
	 *
	 * @return void
	 */
	public function test_reorder_lessons_fails_when_module_id_is_invalid(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/cursos/aulas/reordenar', [
			'module_id' => 0,
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test that admin can reorder lessons successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_reorder_lessons_successfully(): void
	{
		$module_id = $this->createModule();

		$lesson1_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 1',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$lesson2_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 2',
			'sort_order' => 2,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/cursos/aulas/reordenar', [
			'module_id' => $module_id,
			'lesson_ids' => [$lesson2_id, $lesson1_id],
		]);

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
		]);

		$this->seeInDatabase('course_lessons', ['id' => $lesson1_id, 'sort_order' => 2]);
		$this->seeInDatabase('course_lessons', ['id' => $lesson2_id, 'sort_order' => 1]);
	}
}
