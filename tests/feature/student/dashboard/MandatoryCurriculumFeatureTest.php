<?php

namespace tests\feature\student\dashboard;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student enrollment mandatory curriculum snapshot endpoint.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class MandatoryCurriculumFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/matriculas/1/conteudo-obrigatorio');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that owner student retrieves immutable mandatory curriculum snapshot JSON.
	 *
	 * @return void
	 */
	public function test_owner_retrieves_mandatory_curriculum_json(): void
	{
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Snap ' . time(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Snapshot',
			'status' => 'active',
			'access_period_type' => 'lifetime',
		]);
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Snapshot',
			'email' => 'snap.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);

		$enrollment_id = $this->haveInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $course_id,
			'origin' => 'free',
			'status' => 'active',
		]);

		$this->haveInDatabase('enrollment_curriculum_snapshots', [
			'enrollment_id' => $enrollment_id,
			'course_id' => $course_id,
			'snapshot_version' => 1,
			'total_required_modules' => 1,
			'total_required_lessons' => 1,
			'total_required_blocks' => 1,
			'curriculum_snapshot' => json_encode(['modules' => [['module_id' => 1, 'title' => 'Mod 1', 'lessons' => []]]]),
		]);

		$response = $this->actingAsStudent(['user_id' => $student_id])->get('aluno/matriculas/' . $enrollment_id . '/conteudo-obrigatorio');

		$response->assertOk();
		$response->assertJson(['enrollment_id' => $enrollment_id, 'total_required_blocks' => 1]);
	}
}
