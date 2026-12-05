<?php

namespace tests\feature\student\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student unread announcements count endpoint.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class UnreadCountFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/avisos/nao-lidas');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test unread count returns only non-deleted unread announcements belonging to caller.
	 *
	 * @return void
	 */
	public function test_student_unread_count_excludes_read_and_deleted_announcements(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$student_one_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Contagem',
			'email' => 'contagem_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$student_two_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Outro Contagem',
			'email' => 'contagem2_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$active_unread_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Ativo Nao Lido',
			'body' => 'Mensagem ativa.',
			'priority' => 'normal',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$active_read_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Ativo Ja Lido',
			'body' => 'Mensagem lida.',
			'priority' => 'normal',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$deleted_unread_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Deletado Nao Lido',
			'body' => 'Mensagem excluida.',
			'priority' => 'normal',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
			'deleted_at' => $now,
		]);

		$other_student_only_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Outro Aluno',
			'body' => 'Apenas outro aluno.',
			'priority' => 'normal',
			'target_type' => 'single_student',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $active_unread_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => null,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $active_read_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => $now,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $deleted_unread_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => null,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $other_student_only_id,
			'recipient_user_id' => $student_two_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$response = $this->actingAsStudent([
			'user_id' => $student_one_id,
		])->getJson('aluno/avisos/nao-lidas');

		$response->assertOk();
		$response->assertJson([
			'success' => true,
			'unread_count' => 1,
		]);
	}
}
