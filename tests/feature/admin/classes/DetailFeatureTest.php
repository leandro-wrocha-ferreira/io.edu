<?php

namespace tests\feature\admin\classes;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin class cohort detail view.
 */
class DetailFeatureTest extends FeatureTestCase
{
	/**
	 * Create a test course and class in the database.
	 *
	 * @return int
	 */
	private function createClass(): int
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Detalhe Turma ' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Detalhe Turma ' . time(),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Detalhe ' . time(),
			'status' => 'draft',
			'enrollment_limit_type' => 'unlimited',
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
		$class_id = $this->createClass();
		$response = $this->get('admin/turmas/' . $class_id);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access class detail and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_class_detail(): void
	{
		$class_id = $this->createClass();
		$response = $this->actingAsStudent()->get('admin/turmas/' . $class_id);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view class detail page.
	 *
	 * @return void
	 */
	public function test_admin_can_view_class_detail(): void
	{
		$class_id = $this->createClass();
		$response = $this->actingAsAdmin()->get('admin/turmas/' . $class_id);

		$response->assertStatus(200);
		$response->assertSee('Resumo Operacional');
	}
}
