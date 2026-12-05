<?php

namespace tests\feature\student\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for the student announcements inbox board.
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
		$response = $this->get('aluno/avisos');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that non-student non-admin role receives 403 when accessing student announcements.
	 *
	 * @return void
	 */
	public function test_non_student_manager_role_receives_403(): void
	{
		$now = date('Y-m-d H:i:s');
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Gestor Academico',
			'slug' => 'gestor_acad_' . uniqid(),
			'description' => 'Non-student role',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$manager_id = $this->haveInDatabase('users', [
			'name' => 'Gestor Somente Admin',
			'email' => 'gestor_only_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $manager_id, 'role_id' => $role_id]);

		$response = $this->actingAs([
			'user_id' => $manager_id,
			'user_name' => 'Gestor Somente Admin',
			'user_email' => 'gestor@ioedu.com.br',
			'user_role' => 'gestor_acad',
			'is_admin' => false,
			'logged_in' => true,
		])->get('aluno/avisos');

		$response->assertStatus(403);
	}

	/**
	 * Test that student sees only their own announcements and supports unread filtering.
	 *
	 * @return void
	 */
	public function test_student_sees_only_own_announcements_and_unread_filter_works(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$student_one_id = $this->haveInDatabase('users', [
			'name' => 'Estudante Mural Um',
			'email' => 'stu_mural_1_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$student_two_id = $this->haveInDatabase('users', [
			'name' => 'Estudante Mural Dois',
			'email' => 'stu_mural_2_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$unread_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Nao Lido Aluno Um',
			'body' => 'Conteudo pendente de leitura.',
			'priority' => 'urgent',
			'target_type' => 'single_student',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$read_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Ja Visto Aluno Um',
			'body' => 'Conteudo ja visualizado.',
			'priority' => 'normal',
			'target_type' => 'single_student',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$other_student_announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Privado Aluno Dois',
			'body' => 'Restrito ao estudante dois.',
			'priority' => 'normal',
			'target_type' => 'single_student',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $unread_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => null,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $read_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => $now,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $other_student_announcement_id,
			'recipient_user_id' => $student_two_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$all_response = $this->actingAsStudent([
			'user_id' => $student_one_id,
		])->get('aluno/avisos');

		$all_response->assertOk();
		$all_response->assertSee('Mural de Avisos');
		$all_response->assertSee('1 não lido(s)');
		$all_response->assertSee('Aviso Nao Lido Aluno Um');
		$all_response->assertSee('Aviso Ja Visto Aluno Um');
		$all_response->assertDontSee('Aviso Privado Aluno Dois');

		$unread_response = $this->actingAsStudent([
			'user_id' => $student_one_id,
		])->get('aluno/avisos?filtro=nao-lidas');

		$unread_response->assertOk();
		$unread_response->assertSee('Aviso Nao Lido Aluno Um');
		$unread_response->assertDontSee('Aviso Ja Visto Aluno Um');
	}
}
