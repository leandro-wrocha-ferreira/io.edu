<?php

namespace tests\feature\student\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student marking announcements as read.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class MarkAsReadFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/avisos/marcar-lido/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student can mark announcement as read via AJAX without affecting other students.
	 *
	 * @return void
	 */
	public function test_student_can_mark_as_read_via_ajax_and_html(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$student_one_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Marca Lido',
			'email' => 'marca_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$student_two_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Colega',
			'email' => 'colega_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$first_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Ajax 1',
			'body' => 'Corpo 1.',
			'priority' => 'normal',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$second_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso HTML 2',
			'body' => 'Corpo 2.',
			'priority' => 'normal',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $first_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => null,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $first_id,
			'recipient_user_id' => $student_two_id,
			'read_at' => null,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $second_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$ajax_response = $this->actingAsStudent([
			'user_id' => $student_one_id,
		])->postJson('aluno/avisos/marcar-lido/' . $first_id, []);

		$ajax_response->assertOk();
		$payload = $ajax_response->decodeJson();
		$this->assertTrue($payload['success']);
		$this->assertSame(1, $payload['data']['unread_count']);
		$this->assertNotEmpty($payload['data']['read_at']);

		// Peer student stays unread
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $first_id,
			'recipient_user_id' => $student_two_id,
			'read_at' => null,
		]);

		// HTML POST fallback on second announcement
		$html_response = $this->actingAsStudent([
			'user_id' => $student_one_id,
		])->post('aluno/avisos/marcar-lido/' . $second_id, []);

		$html_response->assertRedirect('aluno/avisos');

		$second_read_at = $this->grabFromDatabase('announcement_recipients', 'read_at', [
			'announcement_id' => $second_id,
			'recipient_user_id' => $student_one_id,
		]);
		$this->assertNotNull($second_read_at);
	}

	/**
	 * Test that non-recipient student receives 403 when posting mark-as-read.
	 *
	 * @return void
	 */
	public function test_non_recipient_student_receives_403(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Sem Destino',
			'email' => 'sem_dest_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Exclusivo Terceiro',
			'body' => 'Corpo privado.',
			'priority' => 'normal',
			'target_type' => 'single_student',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$response = $this->actingAsStudent([
			'user_id' => $student_id,
		])->postJson('aluno/avisos/marcar-lido/' . $announcement_id, []);

		$response->assertStatus(403);
	}
}
