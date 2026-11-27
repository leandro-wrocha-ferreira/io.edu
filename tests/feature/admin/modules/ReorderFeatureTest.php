<?php

namespace tests\feature\admin\modules;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for module reordering endpoint.
 */
class ReorderFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Reorder Mod ' . time(),
				'slug' => 'cat-reorder-mod-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		return $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Reorder Mod ' . time(),
			'slug' => 'curso-reorder-mod-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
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
		$response = $this->post('admin/cursos/modulos/reordenar', [
			'course_id' => 1,
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot reorder modules and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_reorder_modules(): void
	{
		$response = $this->actingAsStudent()->post('admin/cursos/modulos/reordenar', [
			'course_id' => 1,
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test validation failure when course_id is missing.
	 *
	 * @return void
	 */
	public function test_reorder_modules_fails_when_course_id_is_missing(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/cursos/modulos/reordenar', [
			'course_id' => '',
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test that admin can reorder modules successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_reorder_modules_successfully(): void
	{
		$course_id = $this->createCourse();

		$module_1 = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo 1',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$module_2 = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo 2',
			'sort_order' => 2,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->post('admin/cursos/modulos/reordenar', [
			'course_id' => $course_id,
			'module_ids' => [$module_2, $module_1],
		]);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
		]);
	}
}
