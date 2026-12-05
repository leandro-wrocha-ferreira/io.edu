<?php

namespace tests\feature\admin\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for marking received announcements as read in admin inbox.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class MarkAsReadFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('admin/avisos/recebidos/marcar-lido/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access admin mark-as-read endpoint.
	 *
	 * @return void
	 */
	public function test_student_cannot_mark_admin_inbox_as_read(): void
	{
		$response = $this->actingAsStudent()->post('admin/avisos/recebidos/marcar-lido/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that manager can mark announcement as read via AJAX, updating unread count idempotently.
	 *
	 * @return void
	 */
	public function test_manager_can_mark_as_read_via_ajax_and_remains_idempotent(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Financeiro Gestor',
			'slug' => 'fin_mgr_' . uniqid(),
			'description' => 'Finance manager role',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$manager_id = $this->haveInDatabase('users', [
			'name' => 'Gestor Financeiro',
			'email' => 'fin_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $manager_id, 'role_id' => $role_id]);

		$other_manager_id = $this->haveInDatabase('users', [
			'name' => 'Outro Financeiro',
			'email' => 'fin2_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $other_manager_id, 'role_id' => $role_id]);

		$first_announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Fechamento Caixa 1',
			'body' => 'Primeiro informe.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => $role_id,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$second_announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Fechamento Caixa 2',
			'body' => 'Segundo informe.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => $role_id,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $first_announcement_id,
			'recipient_user_id' => $manager_id,
			'read_at' => null,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $first_announcement_id,
			'recipient_user_id' => $other_manager_id,
			'read_at' => null,
			'created_at' => $now,
		]);
		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $second_announcement_id,
			'recipient_user_id' => $manager_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$session_user = [
			'user_id' => $manager_id,
			'user_name' => 'Gestor Financeiro',
			'user_email' => 'fin@ioedu.com.br',
			'user_role' => 'fin_mgr',
			'is_admin' => false,
			'logged_in' => true,
		];

		$response = $this->actingAs($session_user)->postJson(
			'admin/avisos/recebidos/marcar-lido/' . $first_announcement_id,
			[]
		);

		$response->assertOk();
		$payload = $response->decodeJson();
		$this->assertTrue($payload['success']);
		$this->assertSame(1, $payload['data']['unread_count']);
		$this->assertNotEmpty($payload['data']['read_at']);

		$first_read_at = $this->grabFromDatabase('announcement_recipients', 'read_at', [
			'announcement_id' => $first_announcement_id,
			'recipient_user_id' => $manager_id,
		]);
		$this->assertNotNull($first_read_at);

		// Other recipient in same role must stay unread
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $first_announcement_id,
			'recipient_user_id' => $other_manager_id,
			'read_at' => null,
		]);

		// Idempotency check
		$repeat_response = $this->actingAs($session_user)->postJson(
			'admin/avisos/recebidos/marcar-lido/' . $first_announcement_id,
			[]
		);
		$repeat_response->assertOk();
		$this->assertSame($first_read_at, $repeat_response->decodeJson()['data']['read_at']);
	}

	/**
	 * Test that non-recipient manager receives 403 on AJAX mark-as-read.
	 *
	 * @return void
	 */
	public function test_non_recipient_manager_receives_403_on_mark_as_read(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Sem Vinculo Aviso',
			'slug' => 'non_rec_' . uniqid(),
			'description' => 'Manager role',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$intruder_id = $this->haveInDatabase('users', [
			'name' => 'Gestor Fora',
			'email' => 'fora_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $intruder_id, 'role_id' => $role_id]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Privado',
			'body' => 'Restrito.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$response = $this->actingAs([
			'user_id' => $intruder_id,
			'user_name' => 'Gestor Fora',
			'user_email' => 'fora@ioedu.com.br',
			'user_role' => 'non_rec',
			'is_admin' => false,
			'logged_in' => true,
		])->postJson('admin/avisos/recebidos/marcar-lido/' . $announcement_id, []);

		$response->assertStatus(403);
	}
}
