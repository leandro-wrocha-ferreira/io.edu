<?php

namespace tests\feature\admin\lessons;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for lesson save (create and update) via AJAX.
 */
class SaveFeatureTest extends FeatureTestCase
{
	/**
	 * Helper to create a course and a module.
	 *
	 * @return int Module ID
	 */
	private function createModule(): int
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Save Lesson ' . time(),
				'slug' => 'cat-save-les-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Save Lesson ' . time(),
			'slug' => 'curso-save-les-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Save Lesson',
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
		$response = $this->post('admin/cursos/aulas/salvar', [
			'title' => 'Aula 1',
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot save lessons and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_save_lesson(): void
	{
		$response = $this->actingAsStudent()->post('admin/cursos/aulas/salvar', [
			'title' => 'Aula 1',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test validation failure when title is missing.
	 *
	 * @return void
	 */
	public function test_save_lesson_fails_when_title_is_missing(): void
	{
		$module_id = $this->createModule();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/aulas/salvar', [
			'module_id' => $module_id,
			'title' => '',
		]);

		$response->assertStatus(422);
		$response->assertJson([
			'error' => true,
		]);
	}

	/**
	 * Test validation failure when module_id is missing on creation.
	 *
	 * @return void
	 */
	public function test_save_lesson_fails_when_module_id_is_missing(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/cursos/aulas/salvar', [
			'title' => 'Aula Valida',
		]);

		$response->assertStatus(422);
		$response->assertJson([
			'error' => true,
		]);
	}

	/**
	 * Test that admin can create a lesson successfully via AJAX.
	 *
	 * @return void
	 */
	public function test_admin_can_create_lesson_successfully(): void
	{
		$module_id = $this->createModule();
		$title = 'Aula Nova AJAX ' . time();

		$response = $this->actingAsAdmin()->post('admin/cursos/aulas/salvar', [
			'module_id' => $module_id,
			'title' => $title,
			'description' => 'Descrição da aula',
			'status' => 'published',
		]);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
		]);
		$this->seeInDatabase('course_lessons', ['module_id' => $module_id, 'title' => $title]);
	}

	/**
	 * Test that admin can update an existing lesson successfully via AJAX.
	 *
	 * @return void
	 */
	public function test_admin_can_update_lesson_successfully(): void
	{
		$module_id = $this->createModule();

		$lesson_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula Original',
			'status' => 'draft',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$updated_title = 'Aula Atualizada ' . time();

		$response = $this->actingAsAdmin()->post('admin/cursos/aulas/salvar', [
			'lesson_id' => $lesson_id,
			'module_id' => $module_id,
			'title' => $updated_title,
			'description' => 'Descrição alterada',
			'status' => 'published',
		]);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
		]);
		$this->seeInDatabase('course_lessons', ['id' => $lesson_id, 'title' => $updated_title]);
	}
}
