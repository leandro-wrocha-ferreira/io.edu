<?php

namespace tests\feature\admin\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student candidate lookup AJAX endpoint in announcement creation.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class AjaxStudentsFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/avisos/alunos-opcoes');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access ajax student options endpoint.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_ajax_students(): void
	{
		$response = $this->actingAsStudent()->get('admin/avisos/alunos-opcoes');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can search active students via JSON endpoint.
	 *
	 * @return void
	 */
	public function test_admin_can_search_active_students_json(): void
	{
		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$now = date('Y-m-d H:i:s');
		$unique_marker = 'SearchTarget_' . uniqid();

		$matching_id = $this->haveInDatabase('users', [
			'name' => $unique_marker . ' Silva',
			'email' => strtolower($unique_marker) . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $matching_id, 'role_id' => $student_role_id]);

		$response = $this->actingAsAdmin()->getJson('admin/avisos/alunos-opcoes?search=' . urlencode($unique_marker));

		$response->assertOk();
		$payload = $response->decodeJson();
		$this->assertTrue($payload['success']);
		$this->assertCount(1, $payload['data']);
		$this->assertSame($matching_id, $payload['data'][0]['id']);
	}

	/**
	 * Test filtering enrolled students by class ID returns only active enrollments in that class.
	 *
	 * @return void
	 */
	public function test_admin_can_filter_enrolled_students_by_class(): void
	{
		$now = date('Y-m-d H:i:s');

		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Filtro',
			'status' => 'active',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Filtro Alunos',
			'status' => 'active',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$class_id = $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Alfa',
			'status' => 'in_progress',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$enrolled_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Matriculado Turma',
			'email' => 'matriculado_turma_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$not_enrolled_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Sem Matricula',
			'email' => 'sem_mat_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('enrollments', [
			'user_id' => $enrolled_id,
			'course_id' => $course_id,
			'class_id' => $class_id,
			'origin' => 'manual',
			'status' => 'active',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$response = $this->actingAsAdmin()->getJson('admin/avisos/alunos-opcoes?class_id=' . $class_id);

		$response->assertOk();
		$payload = $response->decodeJson();
		$this->assertTrue($payload['success']);
		$this->assertCount(1, $payload['data']);
		$this->assertSame($enrolled_id, $payload['data'][0]['id']);
		$this->assertNotSame($not_enrolled_id, $payload['data'][0]['id']);
	}
}
