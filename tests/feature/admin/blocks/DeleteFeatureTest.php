<?php

namespace tests\feature\admin\blocks;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for lesson block deletion endpoint.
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
				'name' => 'Categoria Blk Del ' . time(),
				'slug' => 'cat-blk-del-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Blk Del ' . time(),
			'slug' => 'curso-blk-del-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Blk Del',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula Blk Del',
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
		$response = $this->get('admin/cursos/blocos/excluir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot delete block and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_delete_block(): void
	{
		$response = $this->actingAsStudent()->get('admin/cursos/blocos/excluir/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can delete block successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_delete_block_successfully(): void
	{
		$lesson_id = $this->createLesson();

		$create_response = $this->actingAsAdmin()->post('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'text',
			'payload' => ['content' => 'Bloco a excluir'],
		]);
		$block_id = $create_response->json()['block']['id'];

		$response = $this->actingAsAdmin()->get("admin/cursos/blocos/excluir/{$block_id}");

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
			'message' => 'Bloco de conteúdo excluído com sucesso!',
		]);

		$this->seeSoftDeletedInDatabase('lesson_blocks', ['id' => $block_id]);
	}
}
