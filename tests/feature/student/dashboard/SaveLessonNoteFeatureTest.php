<?php

namespace tests\feature\student\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for saving student personal notes on a lesson.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class SaveLessonNoteFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/aula/1/licao/1/anotacoes', ['content' => 'Nota']);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test saving personal lesson note persists in database and renders on reload.
	 *
	 * @return void
	 */
	public function test_student_can_save_lesson_notes(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Notes ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Anotações',
			'status' => 'active',
			'access_period_type' => 'lifetime',
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Anotações',
			'email' => 'anotacoes.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$enrollment_id = $this->haveInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $course_id,
			'origin' => 'free',
			'status' => 'active',
		]);
		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Módulo 1',
			'sort_order' => 1,
			'status' => 'published',
		]);
		$lesson_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 1',
			'sort_order' => 1,
			'status' => 'published',
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/aula/' . $course_id . '/licao/' . $lesson_id . '/anotacoes', [
				'content' => 'Revisar padrões de domínio antes da prova.',
			]);

		$response->assertOk();
		$json = $response->json();
		$this->assertTrue($json['success']);
		$this->seeInDatabase('enrollment_lesson_notes', [
			'enrollment_id' => $enrollment_id,
			'lesson_id' => $lesson_id,
			'content' => 'Revisar padrões de domínio antes da prova.',
		]);

		$view_response = $this->actingAsStudent(['user_id' => $student_id])
			->get('aluno/aula/' . $course_id . '/' . $lesson_id);
		$view_response->assertOk();
		$view_response->assertSee('Revisar padrões de domínio antes da prova.');
	}
}
