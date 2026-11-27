<?php

namespace tests\feature\admin\courses;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for course archiving route.
 */
class ArchiveFeatureTest extends FeatureTestCase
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
				'name' => 'Categoria Archive ' . time(),
				'slug' => 'cat-archive-' . time(),
				'status' => 'active',
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s'),
			]);
		} else {
			$category_id = (int) $category['id'];
		}

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Para Arquivar ' . time(),
			'slug' => 'curso-archive-' . time() . rand(100, 999),
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 1,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		return $course_id;
	}

	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$course_id = $this->createCourse();
		$response = $this->get('admin/cursos/arquivar/' . $course_id);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot archive courses and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_archive_course(): void
	{
		$course_id = $this->createCourse();
		$response = $this->actingAsStudent()->get('admin/cursos/arquivar/' . $course_id);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can archive a course successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_archive_course_successfully(): void
	{
		$course_id = $this->createCourse();

		$response = $this->actingAsAdmin()->get('admin/cursos/arquivar/' . $course_id);

		$response->assertRedirect('admin/cursos');
		$this->seeInDatabase('courses', ['id' => $course_id, 'status' => 'archived']);
	}
}
