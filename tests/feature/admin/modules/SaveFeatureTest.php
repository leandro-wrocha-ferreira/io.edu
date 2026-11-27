<?php

namespace tests\feature\admin\modules;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for module save (create and update) endpoint.
 */
class SaveFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Modulo ' . time(),
				'slug' => 'cat-mod-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		return $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Modulo ' . time(),
			'slug' => 'curso-mod-' . time() . rand(100, 999),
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
		$response = $this->post('admin/cursos/modulos/salvar', [
			'title' => 'Modulo 1',
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot save modules and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_save_module(): void
	{
		$response = $this->actingAsStudent()->post('admin/cursos/modulos/salvar', [
			'title' => 'Modulo 1',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test validation failure when title is missing.
	 *
	 * @return void
	 */
	public function test_save_module_fails_when_title_is_missing(): void
	{
		$course_id = $this->createCourse();

		$response = $this->actingAsAdmin()->postJson('admin/cursos/modulos/salvar', [
			'course_id' => $course_id,
			'title' => '',
		]);

		$response->assertStatus(422);
		$response->assertJson([
			'error' => true,
		]);
	}

	/**
	 * Test validation failure when course_id is missing on creation.
	 *
	 * @return void
	 */
	public function test_save_module_fails_when_course_id_is_missing(): void
	{
		$response = $this->actingAsAdmin()->postJson('admin/cursos/modulos/salvar', [
			'title' => 'Modulo Valido',
		]);

		$response->assertStatus(422);
		$response->assertJson([
			'error' => true,
		]);
	}

	/**
	 * Test that admin can create a module successfully via AJAX.
	 *
	 * @return void
	 */
	public function test_admin_can_create_module_successfully(): void
	{
		$course_id = $this->createCourse();
		$title = 'Módulo Novo AJAX ' . time();

		$response = $this->actingAsAdmin()->post('admin/cursos/modulos/salvar', [
			'course_id' => $course_id,
			'title' => $title,
			'description' => 'Descrição do módulo novo',
			'status' => 'published',
		]);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
		]);
		$this->seeInDatabase('course_modules', ['course_id' => $course_id, 'title' => $title]);
	}

	/**
	 * Test that admin can update an existing module successfully via AJAX.
	 *
	 * @return void
	 */
	public function test_admin_can_update_module_successfully(): void
	{
		$course_id = $this->createCourse();

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Módulo Original',
			'status' => 'draft',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$updated_title = 'Módulo Atualizado ' . time();

		$response = $this->actingAsAdmin()->post('admin/cursos/modulos/salvar', [
			'module_id' => $module_id,
			'course_id' => $course_id,
			'title' => $updated_title,
			'description' => 'Nova descrição',
			'status' => 'published',
		]);

		$response->assertOk();
		$response->assertJson([
			'success' => true,
		]);
		$this->seeInDatabase('course_modules', ['id' => $module_id, 'title' => $updated_title]);
	}
}
