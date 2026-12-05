<?php

namespace tests\feature\admin\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for administrative/manager received announcements inbox.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class InboxFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/avisos/recebidos');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access admin received announcements inbox.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_admin_inbox(): void
	{
		$response = $this->actingAsStudent()->get('admin/avisos/recebidos');

		$response->assertStatus(403);
	}

	/**
	 * Test that a custom manager role without notifications.view permission can read their own inbox.
	 *
	 * @return void
	 */
	public function test_manager_without_notifications_view_can_access_own_inbox(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Secretaria Escolar',
			'slug' => 'secretaria_' . uniqid(),
			'description' => 'Non-admin manager role',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$manager_id = $this->haveInDatabase('users', [
			'name' => 'Secretaria Maria',
			'email' => 'secretaria_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $manager_id, 'role_id' => $role_id]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Comunicado Secretaria',
			'body' => 'Atualização do calendário de matrículas.',
			'priority' => 'important',
			'target_type' => 'admin_role',
			'target_role_id' => $role_id,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $manager_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$response = $this->actingAs([
			'user_id' => $manager_id,
			'user_name' => 'Secretaria Maria',
			'user_email' => 'secretaria@ioedu.com.br',
			'user_role' => 'secretaria',
			'is_admin' => false,
			'logged_in' => true,
		])->get('admin/avisos/recebidos');

		$response->assertOk();
		$response->assertSee('Avisos Recebidos');
		$response->assertSee('Comunicado Secretaria');
		$response->assertSee('1 não lido(s)');
	}

	/**
	 * Test filtering admin inbox by unread announcements.
	 *
	 * @return void
	 */
	public function test_admin_inbox_filters_unread_announcements(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$unread_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Item Nao Lido Gestao',
			'body' => 'Pendente.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$read_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Item Ja Visto Gestao',
			'body' => 'Concluido.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $unread_id,
			'recipient_user_id' => $admin_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $read_id,
			'recipient_user_id' => $admin_id,
			'read_at' => $now,
			'created_at' => $now,
		]);

		$response = $this->actingAs([
			'user_id' => $admin_id,
			'user_name' => 'Admin',
			'user_email' => 'admin@ioedu.com.br',
			'user_role' => 'admin',
			'is_admin' => true,
			'logged_in' => true,
		])->get('admin/avisos/recebidos?filtro=nao-lidas');

		$response->assertOk();
		$response->assertSee('Item Nao Lido Gestao');
		$response->assertDontSee('Item Ja Visto Gestao');
	}
}
