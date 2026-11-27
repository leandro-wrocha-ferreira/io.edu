<?php

namespace tests\feature\admin\lessons;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for lesson editor interface.
 */
class EditorFeatureTest extends FeatureTestCase
{
	/**
	 * Helper to create a course and a module.
	 *
	 * @return array{course_id: int, module_id: int}
	 */
	private function createCourseAndModule(): array
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Editor ' . time(),
				'slug' => 'cat-editor-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Editor ' . time(),
			'slug' => 'curso-editor-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Editor',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return ['course_id' => $course_id, 'module_id' => $module_id];
	}

	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$data = $this->createCourseAndModule();
		$response = $this->get('admin/cursos/' . $data['course_id'] . '/aulas/editor');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access editor and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_editor(): void
	{
		$data = $this->createCourseAndModule();
		$response = $this->actingAsStudent()->get('admin/cursos/' . $data['course_id'] . '/aulas/editor');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view lesson editor for a new lesson.
	 *
	 * @return void
	 */
	public function test_admin_can_view_editor_for_new_lesson(): void
	{
		$data = $this->createCourseAndModule();

		$response = $this->actingAsAdmin()->get('admin/cursos/' . $data['course_id'] . '/aulas/editor');

		$response->assertOk();
		$response->assertSee('Nova Aula');
	}

	/**
	 * Test that admin can view lesson editor for an existing lesson.
	 *
	 * @return void
	 */
	public function test_admin_can_view_editor_for_existing_lesson(): void
	{
		$data = $this->createCourseAndModule();

		$lesson_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $data['module_id'],
			'title' => 'Aula Existente',
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/cursos/' . $data['course_id'] . '/aulas/editor/' . $lesson_id);

		$response->assertOk();
		$response->assertSee('Editor de Aula');
	}

	/**
	 * Test that admin can create a lesson via editor form POST.
	 *
	 * @return void
	 */
	public function test_admin_can_create_lesson_via_editor_form(): void
	{
		$data = $this->createCourseAndModule();
		$title = 'Aula Criada Via Form ' . time();

		$response = $this->actingAsAdmin()->post('admin/cursos/' . $data['course_id'] . '/aulas/editor', [
			'module_id' => $data['module_id'],
			'title' => $title,
			'description' => 'Descricao',
			'status' => 'published',
		]);

		$response->assertRedirect('admin/cursos/' . $data['course_id'] . '/aulas/editor/');
		$this->seeInDatabase('course_lessons', ['module_id' => $data['module_id'], 'title' => $title]);
	}
}
