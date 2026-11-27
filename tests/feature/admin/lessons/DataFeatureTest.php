<?php

namespace tests\feature\admin\lessons;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for lesson data (ajax_data) endpoint.
 */
class DataFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Data Les ' . time(),
				'slug' => 'cat-data-les-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Data Les ' . time(),
			'slug' => 'curso-data-les-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Modulo Data Lessons',
			'sort_order' => 1,
			'status' => 'published',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula Data Test',
			'description' => 'Descricao da aula data',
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
		$response = $this->get('admin/cursos/aulas/dados/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot get lesson data and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_get_lesson_data(): void
	{
		$response = $this->actingAsStudent()->get('admin/cursos/aulas/dados/1');

		$response->assertStatus(403);
	}

	/**
	 * Test 404 when lesson does not exist.
	 *
	 * @return void
	 */
	public function test_get_lesson_data_returns_404_when_not_found(): void
	{
		$response = $this->actingAsAdmin()->getJson('admin/cursos/aulas/dados/999999');

		$response->assertStatus(404);
	}

	/**
	 * Test that admin can get lesson data successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_get_lesson_data_successfully(): void
	{
		$lesson_id = $this->createLesson();

		$response = $this->actingAsAdmin()->getJson("admin/cursos/aulas/dados/{$lesson_id}");

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
		]);

		$data = $response->json();
		$this->assertEquals($lesson_id, (int) $data['lesson']['id']);
		$this->assertEquals('Aula Data Test', $data['lesson']['title']);
		$this->assertEquals('Descricao da aula data', $data['lesson']['description']);
	}
}
