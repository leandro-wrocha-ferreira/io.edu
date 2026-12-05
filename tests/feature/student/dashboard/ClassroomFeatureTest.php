<?php

namespace tests\feature\student\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student virtual classroom routes and persistence.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ClassroomFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/aula/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student without active enrollment receives 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_student_without_enrollment_is_forbidden(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Classroom ' . time(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Sem Matrícula',
			'status' => 'active',
			'access_period_type' => 'lifetime',
		]);

		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Sem Matrícula',
			'email' => 'sem.mat.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])
			->withHeader('X-App-Json', 'application/json')
			->get('aluno/aula/' . $course_id);

		$response->assertStatus(403);
	}

	/**
	 * Test that student with active enrollment sees real database curriculum, blocks, and specific lesson.
	 *
	 * @return void
	 */
	public function test_student_with_active_enrollment_can_access_classroom(): void
	{
		$fixture = $this->create_classroom_fixture();

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->get('aluno/aula/' . $fixture['course_id']);

		$response->assertOk();
		$response->assertSee('Curso Real do Banco');
		$response->assertSee('Módulo Publicado Real');
		$response->assertSee('Aula 1 Publicada');
		$response->assertSee('Aula 2 Publicada');
		$response->assertSee('apostila-real.pdf');
		$response->assertDontSee('Aula Rascunho Secreta');
		$response->assertSee('video-js.css');
		$response->assertSee('video.min.js');
		$response->assertSee('videojs-youtube.min.js');
		$response->assertSee('classroom-video-player');
		$response->assertDontSee('plyr.css');
		$response->assertDontSee('plyr.js');
		$response->assertDontSee('classroom-plyr-target');

		$second_response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->get('aluno/aula/' . $fixture['course_id'] . '/' . $fixture['lesson_two_id']);

		$second_response->assertOk();
		$second_response->assertSee('Aula 2 Publicada');
		$second_response->assertSee('Conteúdo textual da segunda aula');
	}

	/**
	 * Test toggling lesson completion persists in database and recalculates progress.
	 *
	 * @return void
	 */
	public function test_student_can_toggle_lesson_completion(): void
	{
		$fixture = $this->create_classroom_fixture();

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/aula/' . $fixture['course_id'] . '/licao/' . $fixture['lesson_one_id'] . '/concluir', [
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
			'enrollment_id' => $fixture['enrollment_id'],
			'lesson_id' => $fixture['lesson_one_id'],
			'is_completed' => 1,
		]);
	}

	/**
	 * Test saving personal lesson note persists in database and renders on reload.
	 *
	 * @return void
	 */
	public function test_student_can_save_lesson_notes(): void
	{
		$fixture = $this->create_classroom_fixture();

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/aula/' . $fixture['course_id'] . '/licao/' . $fixture['lesson_one_id'] . '/anotacoes', [
				'content' => 'Revisar padrões de domínio antes da prova.',
			]);

		$response->assertOk();
		$json = $response->json();
		$this->assertTrue($json['success']);
		$this->seeInDatabase('enrollment_lesson_notes', [
			'enrollment_id' => $fixture['enrollment_id'],
			'lesson_id' => $fixture['lesson_one_id'],
			'content' => 'Revisar padrões de domínio antes da prova.',
		]);

		$view_response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->get('aluno/aula/' . $fixture['course_id'] . '/' . $fixture['lesson_one_id']);
		$view_response->assertOk();
		$view_response->assertSee('Revisar padrões de domínio antes da prova.');
	}

	/**
	 * Test video playback progress endpoint persists watched seconds and auto-completes at threshold.
	 *
	 * @return void
	 */
	public function test_student_can_update_playback_progress_and_auto_complete(): void
	{
		$fixture = $this->create_classroom_fixture();

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/aula/' . $fixture['course_id'] . '/licao/' . $fixture['lesson_one_id'] . '/progresso', [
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
			'enrollment_id' => $fixture['enrollment_id'],
			'lesson_id' => $fixture['lesson_one_id'],
			'is_completed' => 1,
			'watched_seconds' => 250,
		]);
	}

	/**
	 * Create a complete enrolled student + course + published curriculum fixture.
	 *
	 * @return array{student_id: int, course_id: int, enrollment_id: int, module_id: int, lesson_one_id: int, lesson_two_id: int}
	 */
	private function create_classroom_fixture(): array
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Classroom ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Real do Banco',
			'status' => 'active',
			'access_period_type' => 'lifetime',
			'video_min_completion_percentage' => 80,
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Matriculado',
			'email' => 'matriculado.' . uniqid() . '@ioedu.com.br',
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
			'title' => 'Módulo Publicado Real',
			'sort_order' => 1,
			'status' => 'published',
		]);
		$lesson_one_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 1 Publicada',
			'description' => 'Descrição da primeira aula',
			'sort_order' => 1,
			'status' => 'published',
		]);
		$lesson_two_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 2 Publicada',
			'description' => 'Descrição da segunda aula',
			'sort_order' => 2,
			'status' => 'published',
		]);
		$this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula Rascunho Secreta',
			'sort_order' => 3,
			'status' => 'draft',
		]);

		$video_block_id = $this->haveInDatabase('lesson_blocks', [
			'lesson_id' => $lesson_one_id,
			'type' => 'video',
			'sort_order' => 1,
			'is_required' => 1,
		]);
		$this->haveInDatabase('video_blocks', [
			'block_id' => $video_block_id,
			'provider' => 'youtube',
			'url' => 'dQw4w9WgXcQ',
			'duration_in_seconds' => 300,
		]);

		$attachment_block_id = $this->haveInDatabase('lesson_blocks', [
			'lesson_id' => $lesson_one_id,
			'type' => 'attachment',
			'sort_order' => 2,
			'is_required' => 0,
		]);
		$this->haveInDatabase('attachment_blocks', [
			'block_id' => $attachment_block_id,
			'filename' => 'apostila-real.pdf',
			'filepath' => 'https://cdn.example.com/apostila-real.pdf',
			'file_size' => 1048576,
			'file_type' => 'application/pdf',
			'min_reading_time_in_minutes' => 5,
		]);

		$text_block_id = $this->haveInDatabase('lesson_blocks', [
			'lesson_id' => $lesson_two_id,
			'type' => 'text',
			'sort_order' => 1,
			'is_required' => 1,
		]);
		$this->haveInDatabase('text_blocks', [
			'block_id' => $text_block_id,
			'content' => '<p>Conteúdo textual da segunda aula</p>',
			'min_reading_time_in_minutes' => 3,
		]);

		return [
			'student_id' => $student_id,
			'course_id' => $course_id,
			'enrollment_id' => $enrollment_id,
			'module_id' => $module_id,
			'lesson_one_id' => $lesson_one_id,
			'lesson_two_id' => $lesson_two_id,
		];
	}
}
