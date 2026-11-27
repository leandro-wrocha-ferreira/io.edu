<?php

namespace tests\feature\admin\blocks;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for lesson blocks reordering endpoint.
 */
class ReorderFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Blk Reorder ' . time(),
				'slug' => 'cat-blk-reorder-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Blk Reorder ' . time(),
			'slug' => 'curso-blk-reorder-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Blk Reorder',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula Blk Reorder',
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
		$response = $this->post('admin/cursos/blocos/reordenar', [
			'lesson_id' => 1,
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot reorder blocks and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_reorder_blocks(): void
	{
		$response = $this->actingAsStudent()->post('admin/cursos/blocos/reordenar', [
			'lesson_id' => 1,
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test validation failure when lesson_id is missing.
	 *
	 * @return void
	 */
	public function test_reorder_blocks_fails_when_lesson_id_is_missing(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/reordenar', [
			'lesson_id' => '',
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test validation failure when lesson_id is invalid.
	 *
	 * @return void
	 */
	public function test_reorder_blocks_fails_when_lesson_id_is_invalid(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/reordenar', [
			'lesson_id' => 0,
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test that admin can reorder blocks successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_reorder_blocks_successfully(): void
	{
		$lesson_id = $this->createLesson();

		// Create block 1
		$response1 = $this->actingAsAdmin()->post('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'text',
			'payload' => ['content' => 'Texto 1'],
		]);
		$block1_id = $response1->json()['block']['id'];

		// Create block 2
		$response2 = $this->actingAsAdmin()->post('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'text',
			'payload' => ['content' => 'Texto 2'],
		]);
		$block2_id = $response2->json()['block']['id'];

		$response = $this->actingAsAdmin()->post('admin/cursos/blocos/reordenar', [
			'lesson_id' => $lesson_id,
			'block_ids' => [$block2_id, $block1_id],
		]);

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
		]);

		$this->seeInDatabase('lesson_blocks', ['id' => $block1_id, 'sort_order' => 2]);
		$this->seeInDatabase('lesson_blocks', ['id' => $block2_id, 'sort_order' => 1]);
	}
}
