<?php

namespace tests\feature\student\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for persisting video playback progress and automatic lesson completion.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class UpdateLessonProgressFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/aula/1/licao/1/progresso', ['watched_seconds' => 10]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test video playback progress endpoint persists watched seconds and auto-completes at threshold.
	 *
	 * @return void
	 */
	public function test_student_can_update_playback_progress_and_auto_complete(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Progress ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Vídeo Progresso',
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'video_min_completion_percentage' => 80,
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Progresso',
			'email' => 'progresso.' . uniqid() . '@ioedu.com.br',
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
			->post('aluno/aula/' . $course_id . '/licao/' . $lesson_id . '/progresso', [
				'watched_seconds' => 250,
				'duration_seconds' => 300,
			]);

		$response->assertOk();
		$json = $response->json();
		$this->assertTrue($json['success']);
		$this->assertSame(250, $json['data']['watched_seconds']);
		$this->assertTrue($json['data']['is_completed']);
		$this->assertTrue($json['data']['auto_completed']);
		$this->seeInDatabase('enrollment_lesson_progress', [
			'enrollment_id' => $enrollment_id,
			'lesson_id' => $lesson_id,
			'is_completed' => 1,
			'watched_seconds' => 250,
		]);
	}
}
