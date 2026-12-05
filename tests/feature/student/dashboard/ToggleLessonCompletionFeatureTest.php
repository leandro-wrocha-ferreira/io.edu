<?php

namespace tests\feature\student\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for toggling student lesson completion status.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ToggleLessonCompletionFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/aula/1/licao/1/concluir', ['completed' => true]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test toggling lesson completion persists in database and recalculates progress.
	 *
	 * @return void
	 */
	public function test_student_can_toggle_lesson_completion(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Toggle ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Conclusão',
			'status' => 'active',
			'access_period_type' => 'lifetime',
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Conclusão',
			'email' => 'conclusao.' . uniqid() . '@ioedu.com.br',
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
		$lesson_one_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 1',
			'sort_order' => 1,
			'status' => 'published',
		]);
		$this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 2',
			'sort_order' => 2,
			'status' => 'published',
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/aula/' . $course_id . '/licao/' . $lesson_one_id . '/concluir', [
				'completed' => true,
			]);

		$response->assertOk();
		$json = $response->json();
		$this->assertTrue($json['success']);
		$this->assertTrue($json['data']['is_completed']);
		$this->assertSame(1, $json['data']['completed_lessons']);
		$this->assertSame(2, $json['data']['total_lessons']);
		$this->assertSame(50, $json['data']['progress_percentage']);
		$this->seeInDatabase('enrollment_lesson_progress', [
			'enrollment_id' => $enrollment_id,
			'lesson_id' => $lesson_one_id,
			'is_completed' => 1,
		]);
	}
}
