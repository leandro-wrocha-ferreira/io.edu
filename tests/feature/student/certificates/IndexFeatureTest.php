<?php

namespace tests\feature\student\certificates;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student certificates listing page.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class IndexFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/certificados');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that a non-student, non-admin role receives 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_non_student_role_receives_403(): void
	{
		$response = $this->actingAs([
			'user_id' => 9991,
			'user_name' => 'Operador',
			'user_email' => 'operador@ioedu.com.br',
			'user_role' => 'instructor',
			'logged_in' => true,
		])->get('aluno/certificados');

		$response->assertStatus(403);
	}

	/**
	 * Test student sees issued certificates (even if enrollment later refunded) and eligible courses.
	 *
	 * @return void
	 */
	public function test_student_sees_issued_certificates_and_eligible_courses(): void
	{
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Lucas Almeida',
			'email' => 'lucas.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Cert ' . uniqid(),
			'status' => 'active',
		]);

		$issued_course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Antigo Certificado',
			'status' => 'archived',
			'workload_in_hours' => 30,
			'certificate_enabled' => 1,
			'access_period_type' => 'lifetime',
		]);
		$refunded_enrollment_id = $this->haveInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $issued_course_id,
			'origin' => 'one_time',
			'status' => 'refunded',
		]);
		$this->haveInDatabase('certificates', [
			'user_id' => $student_id,
			'course_id' => $issued_course_id,
			'enrollment_id' => $refunded_enrollment_id,
			'validation_code' => 'CERT-1111-2222-3333',
			'student_name_snapshot' => 'Lucas Almeida',
			'course_title_snapshot' => 'Curso Antigo Certificado',
			'workload_hours_snapshot' => 30,
			'institution_name_snapshot' => 'io.edu',
			'completed_at' => '2026-11-10 10:00:00',
			'issued_at' => '2026-11-10 10:05:00',
		]);

		$eligible_course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Concluído Elegível',
			'status' => 'active',
			'workload_in_hours' => 20,
			'certificate_enabled' => 1,
			'access_period_type' => 'lifetime',
		]);
		$active_enrollment_id = $this->haveInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $eligible_course_id,
			'origin' => 'free',
			'status' => 'active',
		]);
		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $eligible_course_id,
			'title' => 'Módulo 1',
			'sort_order' => 1,
			'status' => 'published',
		]);
		$lesson_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula Única',
			'sort_order' => 1,
			'status' => 'published',
		]);
		$this->haveInDatabase('enrollment_lesson_progress', [
			'enrollment_id' => $active_enrollment_id,
			'lesson_id' => $lesson_id,
			'is_completed' => 1,
			'completed_at' => '2026-11-29 18:00:00',
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id, 'user_name' => 'Lucas Almeida'])
			->get('aluno/certificados');

		$response->assertOk();
		$response->assertSee('Meus Certificados');
		$response->assertSee('Curso Antigo Certificado');
		$response->assertSee('CERT-1111-2222-3333');
		$response->assertSee('Baixar PDF');
		$response->assertSee('Curso Concluído Elegível');
		$response->assertSee('Emitir Certificado');
	}
}
