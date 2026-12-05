<?php

namespace tests\feature\admin\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for soft-deleting sent announcements.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class DeleteFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('admin/avisos/excluir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot delete announcements.
	 *
	 * @return void
	 */
	public function test_student_cannot_delete_announcement(): void
	{
		$response = $this->actingAsStudent()->post('admin/avisos/excluir/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that manager without notifications.delete permission receives 403.
	 *
	 * @return void
	 */
	public function test_manager_without_delete_permission_receives_403(): void
	{
		$now = date('Y-m-d H:i:s');
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Visualizador Sem Exclusao',
			'slug' => 'view_no_del_' . uniqid(),
			'description' => 'Cannot delete notifications',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$view_perm_id = (int) $this->grabFromDatabase('permissions', 'id', ['slug' => 'notifications.view']);
		$this->haveInDatabase('role_permissions', [
			'role_id' => $role_id,
			'permission_id' => $view_perm_id,
		]);

		$manager_id = $this->haveInDatabase('users', [
			'name' => 'Gestor Sem Exclusao',
			'email' => 'sem_exc_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $manager_id, 'role_id' => $role_id]);

		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Protegido',
			'body' => 'Nao pode ser excluido sem permissao.',
			'priority' => 'normal',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$response = $this->actingAs([
			'user_id' => $manager_id,
			'user_name' => 'Gestor Sem Exclusao',
			'user_email' => 'sem_exc@ioedu.com.br',
			'user_role' => 'view_no_del',
			'is_admin' => false,
			'logged_in' => true,
		])->post('admin/avisos/excluir/' . $announcement_id);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin soft-deletes announcement while recipient rows remain intact.
	 *
	 * @return void
	 */
	public function test_admin_can_soft_delete_announcement_keeping_recipient_rows(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Com Aviso Excluido',
			'email' => 'exc_stu_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Para Excluir',
			'body' => 'Deve desaparecer do mural.',
			'priority' => 'normal',
			'target_type' => 'single_student',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $student_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$delete_response = $this->actingAsAdmin()->post('admin/avisos/excluir/' . $announcement_id);
		$delete_response->assertRedirect('admin/avisos');
		$this->seeSoftDeletedInDatabase('announcements', ['id' => $announcement_id]);

		// Student-side exclusion of soft-deleted announcements is covered by
		// student/announcements/UnreadCountFeatureTest: admin and student controllers
		// share the class name Announcements and cannot be loaded in one process.
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $student_id,
			'read_at' => null,
		]);
	}

	/**
	 * Test that admin can soft-delete an announcement via AJAX JSON endpoint.
	 *
	 * @return void
	 */
	public function test_admin_can_soft_delete_announcement_via_ajax(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Delete Ajax',
			'body' => 'Exclusão assíncrona.',
			'priority' => 'normal',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$response = $this->actingAsAdmin()->postJson('admin/avisos/excluir/' . $announcement_id, []);

		$response->assertOk();
		$response->assertJson(['success' => true]);
		$this->seeSoftDeletedInDatabase('announcements', ['id' => $announcement_id]);
	}
}
