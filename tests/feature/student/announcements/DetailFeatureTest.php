<?php

namespace tests\feature\student\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student reading an individual announcement with strict individual tracking.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class DetailFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/avisos/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that opening an announcement marks read_at only for the current student.
	 *
	 * @return void
	 */
	public function test_opening_announcement_marks_only_current_student_as_read(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$student_one_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Leitor',
			'email' => 'leitor_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$student_two_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Que Nao Abriu',
			'email' => 'nao_abriu_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Calendario de Provas',
			'body' => 'As avaliações ocorrerão na próxima segunda-feira.',
			'priority' => 'important',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $student_two_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$response = $this->actingAsStudent([
			'user_id' => $student_one_id,
		])->get('aluno/avisos/' . $announcement_id);

		$response->assertOk();
		$response->assertSee('Calendario de Provas');
		$response->assertSee('As avaliações ocorrerão na próxima segunda-feira.');
		$response->assertSee('Visto em');

		$student_one_read_at = $this->grabFromDatabase('announcement_recipients', 'read_at', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $student_one_id,
		]);
		$this->assertNotNull($student_one_read_at);

		// Strict individual read isolation: peer student remains unread
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $student_two_id,
			'read_at' => null,
		]);
	}

	/**
	 * Test that a non-recipient student receives 403 when trying to open someone else's announcement.
	 *
	 * @return void
	 */
	public function test_non_recipient_student_receives_403(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$owner_student_id = $this->haveInDatabase('users', [
			'name' => 'Dono do Aviso',
			'email' => 'dono_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$other_student_id = $this->haveInDatabase('users', [
			'name' => 'Outro Estudante',
			'email' => 'intruso_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Mensagem Confidencial',
			'body' => 'Somente para o aluno destinatário.',
			'priority' => 'normal',
			'target_type' => 'single_student',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $owner_student_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$response = $this->actingAsStudent([
			'user_id' => $other_student_id,
		])->withHeader('X-App-Json', 'application/json')->get('aluno/avisos/' . $announcement_id);

		$response->assertStatus(403);
		$this->dontSeeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $other_student_id,
		]);
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $owner_student_id,
			'read_at' => null,
		]);
	}
}
