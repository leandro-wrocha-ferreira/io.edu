<?php

namespace tests\feature\admin\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for reading an individual announcement in the admin inbox.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ReadInboxFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/avisos/recebidos/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access admin inbox announcement detail.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_admin_inbox_detail(): void
	{
		$response = $this->actingAsStudent()->get('admin/avisos/recebidos/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that opening admin inbox detail marks read_at exclusively for the current manager.
	 *
	 * @return void
	 */
	public function test_manager_opening_inbox_detail_marks_only_own_recipient_read(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Coordenação Inbox',
			'slug' => 'coord_inbox_' . uniqid(),
			'description' => 'Manager role',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$manager_one_id = $this->haveInDatabase('users', [
			'name' => 'Gestor Um',
			'email' => 'gestor1_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $manager_one_id, 'role_id' => $role_id]);

		$manager_two_id = $this->haveInDatabase('users', [
			'name' => 'Gestor Dois',
			'email' => 'gestor2_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $manager_two_id, 'role_id' => $role_id]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Leitura Individual Gestores',
			'body' => 'Detalhes exclusivos para gestores do setor.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => $role_id,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $manager_one_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $manager_two_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$response = $this->actingAs([
			'user_id' => $manager_one_id,
			'user_name' => 'Gestor Um',
			'user_email' => 'gestor1@ioedu.com.br',
			'user_role' => 'coord_inbox',
			'is_admin' => false,
			'logged_in' => true,
		])->get('admin/avisos/recebidos/' . $announcement_id);

		$response->assertOk();
		$response->assertSee('Leitura Individual Gestores');
		$response->assertSee('Detalhes exclusivos para gestores do setor.');

		$manager_one_read_at = $this->grabFromDatabase('announcement_recipients', 'read_at', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $manager_one_id,
		]);
		$this->assertNotNull($manager_one_read_at);

		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $manager_two_id,
			'read_at' => null,
		]);
	}

	/**
	 * Test that a non-recipient manager receives 403 when trying to read someone else's announcement.
	 *
	 * @return void
	 */
	public function test_non_recipient_manager_receives_403(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Outro Gestor Role',
			'slug' => 'other_mgr_' . uniqid(),
			'description' => 'Manager role',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$intruder_id = $this->haveInDatabase('users', [
			'name' => 'Gestor Nao Destinatario',
			'email' => 'intruder_mgr_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $intruder_id, 'role_id' => $role_id]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Restrito Gestao',
			'body' => 'Somente destinatários.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$response = $this->actingAs([
			'user_id' => $intruder_id,
			'user_name' => 'Gestor Nao Destinatario',
			'user_email' => 'intruder@ioedu.com.br',
			'user_role' => 'other_mgr',
			'is_admin' => false,
			'logged_in' => true,
		])->withHeader('X-App-Json', 'application/json')->get('admin/avisos/recebidos/' . $announcement_id);

		$response->assertStatus(403);
		$this->dontSeeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $intruder_id,
		]);
	}
}
