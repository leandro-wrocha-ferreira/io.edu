<?php

namespace tests\feature\admin\modules;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for module deletion route.
 */
class DeleteFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Del Mod ' . time(),
				'slug' => 'cat-del-mod-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		return $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Del Mod ' . time(),
			'slug' => 'curso-del-mod-' . time() . rand(100, 999),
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
		$response = $this->get('admin/cursos/modulos/excluir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot delete modules and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_delete_module(): void
	{
		$response = $this->actingAsStudent()->get('admin/cursos/modulos/excluir/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can delete a module successfully via AJAX.
	 *
	 * @return void
	 */
	public function test_admin_can_delete_module_successfully(): void
	{
		$course_id = $this->createCourse();

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Para Deletar',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()
			->withHeader('X-Requested-With', 'XMLHttpRequest')
			->get('admin/cursos/modulos/excluir/' . $module_id);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
		]);

		$this->seeSoftDeletedInDatabase('course_modules', ['id' => $module_id]);
	}
}
