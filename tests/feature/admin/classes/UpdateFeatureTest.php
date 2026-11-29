<?php

namespace tests\feature\admin\classes;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin class cohort editing (admin/turmas/(:num)/editar).
 */
class UpdateFeatureTest extends FeatureTestCase
{
	/**
	 * Create a test course and class in the database.
	 *
	 * @return array{course_id: int, class_id: int}
	 */
	private function createFixture(): array
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Edição Turma ' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Edição Turma ' . time(),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$class_id = $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Original',
			'status' => 'draft',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return [
			'course_id' => $course_id,
			'class_id' => $class_id,
		];
	}

	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$fixture = $this->createFixture();
		$response = $this->get('admin/turmas/' . $fixture['class_id'] . '/editar');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student receives 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_student_cannot_edit_class(): void
	{
		$fixture = $this->createFixture();
		$response = $this->actingAsStudent()->get('admin/turmas/' . $fixture['class_id'] . '/editar');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view edit form and update class.
	 *
	 * @return void
	 */
	public function test_admin_can_update_class(): void
	{
		$fixture = $this->createFixture();

		$get_response = $this->actingAsAdmin()->get('admin/turmas/' . $fixture['class_id'] . '/editar');
		$get_response->assertStatus(200);
		$get_response->assertSee('Editar Turma');

		$post_response = $this->actingAsAdmin()->post('admin/turmas/' . $fixture['class_id'] . '/editar', [
			'course_id' => $fixture['course_id'],
			'name' => 'Turma Atualizada Feature',
			'status' => 'in_progress',
			'enrollment_limit_type' => 'limited',
			'max_students' => 50,
		]);

		$post_response->assertRedirect('admin/turmas/' . $fixture['class_id'] . '/editar');
		$updated_name = $this->grabFromDatabase('course_classes', 'name', ['id' => $fixture['class_id']]);
		$this->assertEquals('Turma Atualizada Feature', $updated_name);
	}
}
