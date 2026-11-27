<?php

namespace tests\feature\admin\blocks;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for lesson block save (create and update) via AJAX.
 */
class SaveFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Blk Save ' . time(),
				'slug' => 'cat-blk-save-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Blk Save ' . time(),
			'slug' => 'curso-blk-save-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Blk Save',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula Blk Save',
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
		$response = $this->post('admin/cursos/blocos/salvar', [
			'type' => 'text',
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot save block and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_save_block(): void
	{
		$response = $this->actingAsStudent()->post('admin/cursos/blocos/salvar', [
			'type' => 'text',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test validation failure when type is missing.
	 *
	 * @return void
	 */
	public function test_save_block_fails_when_type_is_missing(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => '',
		]);

		$response->assertStatus(422);
		$response->assertJson([
			'error' => true,
		]);
	}

	/**
	 * Test validation failure when type is invalid.
	 *
	 * @return void
	 */
	public function test_save_block_fails_when_type_is_invalid(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'unsupported_type',
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test validation failure when lesson_id is missing on create.
	 *
	 * @return void
	 */
	public function test_save_block_fails_when_lesson_id_is_missing(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'type' => 'text',
			'payload' => ['content' => 'Some text'],
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test validation failure when video URL is empty.
	 *
	 * @return void
	 */
	public function test_save_block_fails_when_video_url_is_empty(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'video',
			'payload' => ['url' => ''],
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test validation failure when text content is empty.
	 *
	 * @return void
	 */
	public function test_save_block_fails_when_text_content_is_empty(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'text',
			'payload' => ['content' => ''],
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test validation failure when attachment fields are empty.
	 *
	 * @return void
	 */
	public function test_save_block_fails_when_attachment_fields_are_empty(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'attachment',
			'payload' => ['filename' => '', 'filepath' => ''],
		]);

		$response->assertStatus(422);
	}

	/**
	 * Test that admin can create text block successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_create_text_block_successfully(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'text',
			'payload' => ['content' => '<p>Conteudo da aula</p>'],
		]);

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
			'message' => 'Bloco salvo com sucesso!',
		]);

		$data = $response->json();
		$this->assertEquals($lesson_id, (int) $data['block']['lesson_id']);
		$this->assertEquals('text', $data['block']['type']);

		$block_id = $data['block']['id'];
		$this->seeInDatabase('lesson_blocks', ['id' => $block_id, 'type' => 'text']);
	}

	/**
	 * Test that admin can update an existing block successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_update_block_successfully(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'lesson_id' => $lesson_id,
			'type' => 'text',
			'payload' => ['content' => '<p>Texto inicial</p>'],
		]);
		$block_id = $response->json()['block']['id'];

		$update_response = $this->actingAsAdmin()->postJson('admin/cursos/blocos/salvar', [
			'block_id' => $block_id,
			'type' => 'text',
			'payload' => ['content' => '<p>Texto atualizado</p>'],
		]);

		$update_response->assertStatus(200);
		$update_response->assertJson([
			'success' => true,
		]);
		$update_data = $update_response->json();
		$this->assertEquals($block_id, $update_data['block']['id']);
	}
}
