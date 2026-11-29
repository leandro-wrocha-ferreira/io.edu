<?php

namespace tests\feature\admin\classes;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin class status toggle endpoint (admin/turmas/(:num)/status).
 */
class ToggleStatusFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Status Turma ' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Status Turma ' . time(),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Status ' . time(),
			'status' => 'draft',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);
	}

	/**
	 * Test that student cannot toggle class status.
	 *
	 * @return void
	 */
	public function test_student_cannot_toggle_class_status(): void
	{
		$class_id = $this->createClass();
		$response = $this->actingAsStudent()->post('admin/turmas/' . $class_id . '/status', [
			'status' => 'open_enrollment',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can toggle class status via POST.
	 *
	 * @return void
	 */
	public function test_admin_can_toggle_class_status(): void
	{
		$class_id = $this->createClass();

		$response = $this->actingAsAdmin()->post('admin/turmas/' . $class_id . '/status', [
			'status' => 'open_enrollment',
		]);

		$response->assertRedirect('admin/turmas/' . $class_id);
		$status = $this->grabFromDatabase('course_classes', 'status', ['id' => $class_id]);
		$this->assertEquals('open_enrollment', $status);
	}
}
