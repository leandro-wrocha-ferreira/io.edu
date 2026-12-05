<?php

namespace tests\feature\admin\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin announcements listing and datatable endpoint.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class ListFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/avisos');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access admin announcements listing and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_announcements_index(): void
	{
		$response = $this->actingAsStudent()->get('admin/avisos');

		$response->assertStatus(403);
	}

	/**
	 * Test that non-admin manager without notifications.view permission receives 403.
	 *
	 * @return void
	 */
	public function test_manager_without_notifications_view_permission_receives_403(): void
	{
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Gestor Sem Mural',
			'slug' => 'manager_no_notif_' . uniqid(),
			'description' => 'Role without notification permissions',
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$manager_id = $this->haveInDatabase('users', [
			'name' => 'Gestor Restrito',
			'email' => 'gestor_restrito_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
		]);

		$this->haveInDatabase('user_roles', [
			'user_id' => $manager_id,
			'role_id' => $role_id,
		]);

		$response = $this->actingAs([
			'user_id' => $manager_id,
			'user_name' => 'Gestor Restrito',
			'user_email' => 'gestor_restrito@ioedu.com.br',
			'user_role' => 'manager_no_notif',
			'is_admin' => false,
			'logged_in' => true,
		])->get('admin/avisos');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view the announcements listing page.
	 *
	 * @return void
	 */
	public function test_admin_can_access_announcements_index(): void
	{
		$response = $this->actingAsAdmin()->get('admin/avisos');

		$response->assertOk();
		$response->assertSee('Mural de Avisos e Notificações');
		$response->assertSee('Novo Aviso');
	}

	/**
	 * Test that ajax_data endpoint returns datatables json with read tracking progress and filters.
	 *
	 * @return void
	 */
	public function test_admin_can_fetch_announcements_ajax_data_with_progress_and_filter(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$student_one_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Um',
			'email' => 'aluno_um_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$student_two_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Dois',
			'email' => 'aluno_dois_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$students_announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Comunicado Geral Alunos',
			'body' => 'Mensagem para todos os alunos.',
			'priority' => 'important',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $students_announcement_id,
			'recipient_user_id' => $student_one_id,
			'read_at' => $now,
			'created_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $students_announcement_id,
			'recipient_user_id' => $student_two_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Aviso Interno Equipe',
			'body' => 'Mensagem interna administrativa.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$response = $this->actingAsAdmin()->get('admin/avisos/dados?draw=1&start=0&length=10&target_type=all_students');

		$response->assertOk();
		$response->assertJson(['draw' => 1]);

		$payload = $response->decodeJson();
		$this->assertSame(2, $payload['recordsTotal']);
		$this->assertSame(1, $payload['recordsFiltered']);
		$this->assertCount(1, $payload['data']);
		$this->assertStringContainsString('Comunicado Geral Alunos', $payload['data'][0]['title']);
		$this->assertStringContainsString('1 / 2 lidos', $payload['data'][0]['read_progress']);
	}
}
