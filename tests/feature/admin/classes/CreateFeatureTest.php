<?php

namespace tests\feature\admin\classes;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin class cohort creation.
 */
class CreateFeatureTest extends FeatureTestCase
{
	/**
	 * Create a test course in the database.
	 *
	 * @return int
	 */
	private function createCourse(): int
	{
		$category = $this->db->get('categories')->row_array();
		if (!$category) {
			$category_id = $this->haveInDatabase('categories', [
				'name' => 'Categoria Turma ' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		return $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Para Turma ' . time(),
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
		$response = $this->get('admin/turmas/novo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access class creation form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_class_create_form(): void
	{
		$response = $this->actingAsStudent()->get('admin/turmas/novo');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view class creation form page.
	 *
	 * @return void
	 */
	public function test_admin_can_view_class_create_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/turmas/novo');

		$response->assertStatus(200);
		$response->assertSee('Nova Turma');
	}

	/**
	 * Test that admin can create a class cohort via POST.
	 *
	 * @return void
	 */
	public function test_admin_can_create_class_successfully(): void
	{
		$course_id = $this->createCourse();

		$response = $this->actingAsAdmin()->post('admin/turmas/novo', [
			'course_id' => $course_id,
			'name' => 'Turma Feature 2026.1',
			'description' => 'Turma de teste',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'limited',
			'max_students' => 30,
			'enrollment_starts_at' => '2026-01-01T08:00',
			'enrollment_ends_at' => '2026-01-31T23:59',
			'starts_at' => '2026-02-01T19:00',
			'ends_at' => '2026-06-30T22:00',
		]);

		$created_id = (int) $this->grabFromDatabase('course_classes', 'id', ['name' => 'Turma Feature 2026.1']);
		$this->assertGreaterThan(0, $created_id);
		$response->assertRedirect('admin/turmas/' . $created_id . '/editar');
	}
}
