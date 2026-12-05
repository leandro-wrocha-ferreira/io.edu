<?php

namespace tests\feature\admin\announcements;

use app\usecases\notification\jobs\DispatchAnnouncementNotificationsJob;
use tests\feature\FeatureTestCase;

/**
 * Feature tests for multi-target announcement creation.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CreateFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('admin/avisos/novo');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access announcement creation form and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_create_announcement(): void
	{
		$response = $this->actingAsStudent()->get('admin/avisos/novo');

		$response->assertStatus(403);
	}

	/**
	 * Test that user with only notifications.view cannot access notifications.create route.
	 *
	 * @return void
	 */
	public function test_manager_without_create_permission_receives_403(): void
	{
		$now = date('Y-m-d H:i:s');
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Auditor Mural',
			'slug' => 'auditor_mural_' . uniqid(),
			'description' => 'Read-only announcements role',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$view_perm_id = (int) $this->grabFromDatabase('permissions', 'id', ['slug' => 'notifications.view']);
		$this->haveInDatabase('role_permissions', [
			'role_id' => $role_id,
			'permission_id' => $view_perm_id,
		]);

		$manager_id = $this->haveInDatabase('users', [
			'name' => 'Auditor Teste',
			'email' => 'auditor_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('user_roles', [
			'user_id' => $manager_id,
			'role_id' => $role_id,
		]);

		$response = $this->actingAs([
			'user_id' => $manager_id,
			'user_name' => 'Auditor Teste',
			'user_email' => 'auditor@ioedu.com.br',
			'user_role' => 'auditor_mural',
			'is_admin' => false,
			'logged_in' => true,
		])->post('admin/avisos/novo', [
			'title' => 'Tentativa Sem Permissao',
			'body' => 'Corpo do aviso.',
			'priority' => 'normal',
			'target_type' => 'all_students',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can view announcement creation form.
	 *
	 * @return void
	 */
	public function test_admin_can_view_create_announcement_form(): void
	{
		$response = $this->actingAsAdmin()->get('admin/avisos/novo');

		$response->assertOk();
		$response->assertSee('<title>Novo Aviso</title>');
	}

	/**
	 * Test form validation failure when required title is omitted.
	 *
	 * @return void
	 */
	public function test_create_fails_when_title_is_missing(): void
	{
		$response = $this->actingAsAdmin()->post('admin/avisos/novo', [
			'title' => '',
			'body' => 'Corpo valido do comunicado.',
			'priority' => 'normal',
			'target_type' => 'all_students',
		]);

		$response->assertOk();
		$response->assertSee('<title>Novo Aviso</title>');
		$response->assertSee('The Título do Aviso field is required.');
		$this->dontSeeInDatabase('announcements', ['body' => 'Corpo valido do comunicado.']);
	}

	/**
	 * Test sending announcement to all active students creates unread recipients and enqueues queue job.
	 *
	 * @return void
	 */
	public function test_admin_can_send_announcement_to_all_active_students_and_enqueue_job(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$now = date('Y-m-d H:i:s');

		$active_one_id = $this->haveInDatabase('users', [
			'name' => 'Estudante Ativo Um',
			'email' => 'ativo1_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $active_one_id, 'role_id' => $student_role_id]);

		$active_two_id = $this->haveInDatabase('users', [
			'name' => 'Estudante Ativo Dois',
			'email' => 'ativo2_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $active_two_id, 'role_id' => $student_role_id]);

		$inactive_id = $this->haveInDatabase('users', [
			'name' => 'Estudante Inativo',
			'email' => 'inativo_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 0,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $inactive_id, 'role_id' => $student_role_id]);

		$response = $this->actingAs([
			'user_id' => $admin_id,
			'user_name' => 'Admin',
			'user_email' => 'admin@ioedu.com.br',
			'user_role' => 'admin',
			'is_admin' => true,
			'logged_in' => true,
		])->post('admin/avisos/novo', [
			'title' => 'Manutenção Programada',
			'body' => 'O ambiente ficará offline domingo às 03h.',
			'priority' => 'urgent',
			'target_type' => 'all_students',
		]);

		$response->assertRedirect('admin/avisos');

		$announcement_id = (int) $this->grabFromDatabase('announcements', 'id', [
			'title' => 'Manutenção Programada',
			'target_type' => 'all_students',
		]);
		$this->assertGreaterThan(0, $announcement_id);

		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $active_one_id,
			'read_at' => null,
		]);
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $active_two_id,
			'read_at' => null,
		]);
		$this->dontSeeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $inactive_id,
		]);
		$this->seeInDatabase('jobs', [
			'queue' => 'low',
			'job_class' => DispatchAnnouncementNotificationsJob::class,
		]);
	}

	/**
	 * Test sending announcement to a single student delivers exclusively to that student.
	 *
	 * @return void
	 */
	public function test_admin_can_send_announcement_to_single_student(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$student_role_id = (int) $this->grabFromDatabase('roles', 'id', ['slug' => 'student']);
		$now = date('Y-m-d H:i:s');

		$target_student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Alvo',
			'email' => 'alvo_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $target_student_id, 'role_id' => $student_role_id]);

		$other_student_id = $this->haveInDatabase('users', [
			'name' => 'Outro Aluno',
			'email' => 'outro_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $other_student_id, 'role_id' => $student_role_id]);

		$response = $this->actingAs([
			'user_id' => $admin_id,
			'user_name' => 'Admin',
			'user_email' => 'admin@ioedu.com.br',
			'user_role' => 'admin',
			'is_admin' => true,
			'logged_in' => true,
		])->post('admin/avisos/novo', [
			'title' => 'Aviso Individual Financeiro',
			'body' => 'Confira sua documentação pendente.',
			'priority' => 'important',
			'target_type' => 'single_student',
			'recipient_user_id' => $target_student_id,
		]);

		$response->assertRedirect('admin/avisos');

		$announcement_id = (int) $this->grabFromDatabase('announcements', 'id', [
			'title' => 'Aviso Individual Financeiro',
		]);

		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $target_student_id,
			'read_at' => null,
		]);
		$this->dontSeeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $other_student_id,
		]);
	}

	/**
	 * Test sending announcement to selected class students and all class students.
	 *
	 * @return void
	 */
	public function test_admin_can_send_to_selected_and_all_class_students(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Categoria Mural',
			'status' => 'active',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso PHP DDD',
			'status' => 'active',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$class_id = $this->haveInDatabase('course_classes', [
			'course_id' => $course_id,
			'name' => 'Turma Noturna 2026',
			'status' => 'in_progress',
			'enrollment_limit_type' => 'unlimited',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$student_one_id = $this->haveInDatabase('users', [
			'name' => 'Matriculado Um',
			'email' => 'mat1_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$student_two_id = $this->haveInDatabase('users', [
			'name' => 'Matriculado Dois',
			'email' => 'mat2_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$canceled_student_id = $this->haveInDatabase('users', [
			'name' => 'Matricula Cancelada',
			'email' => 'cancel_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('enrollments', [
			'user_id' => $student_one_id,
			'course_id' => $course_id,
			'class_id' => $class_id,
			'origin' => 'manual',
			'status' => 'active',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('enrollments', [
			'user_id' => $student_two_id,
			'course_id' => $course_id,
			'class_id' => $class_id,
			'origin' => 'manual',
			'status' => 'active',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('enrollments', [
			'user_id' => $canceled_student_id,
			'course_id' => $course_id,
			'class_id' => $class_id,
			'origin' => 'manual',
			'status' => 'canceled',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$admin_session = [
			'user_id' => $admin_id,
			'user_name' => 'Admin',
			'user_email' => 'admin@ioedu.com.br',
			'user_role' => 'admin',
			'is_admin' => true,
			'logged_in' => true,
		];

		// 1. Selected class students
		$selected_response = $this->actingAs($admin_session)->post('admin/avisos/novo', [
			'title' => 'Mentoria Grupo Selecionado',
			'body' => 'Reunião extra amanhã às 19h.',
			'priority' => 'normal',
			'target_type' => 'selected_class_students',
			'target_course_id' => $course_id,
			'target_class_id' => $class_id,
			'recipient_user_ids' => [$student_one_id],
		]);
		$selected_response->assertRedirect('admin/avisos');

		$selected_id = (int) $this->grabFromDatabase('announcements', 'id', [
			'title' => 'Mentoria Grupo Selecionado',
		]);
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $selected_id,
			'recipient_user_id' => $student_one_id,
		]);
		$this->dontSeeInDatabase('announcement_recipients', [
			'announcement_id' => $selected_id,
			'recipient_user_id' => $student_two_id,
		]);

		// 2. All active class students
		$class_response = $this->actingAs($admin_session)->post('admin/avisos/novo', [
			'title' => 'Aula Inaugural Turma Noturna',
			'body' => 'Link da sala ao vivo publicado.',
			'priority' => 'important',
			'target_type' => 'all_class_students',
			'target_course_id' => $course_id,
			'target_class_id' => $class_id,
		]);
		$class_response->assertRedirect('admin/avisos');

		$class_announcement_id = (int) $this->grabFromDatabase('announcements', 'id', [
			'title' => 'Aula Inaugural Turma Noturna',
		]);
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $class_announcement_id,
			'recipient_user_id' => $student_one_id,
		]);
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $class_announcement_id,
			'recipient_user_id' => $student_two_id,
		]);
		$this->dontSeeInDatabase('announcement_recipients', [
			'announcement_id' => $class_announcement_id,
			'recipient_user_id' => $canceled_student_id,
		]);
	}

	/**
	 * Test sending announcement to an administrative role targets all active users in that role.
	 *
	 * @return void
	 */
	public function test_admin_can_send_announcement_to_admin_role(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$coord_role_id = $this->haveInDatabase('roles', [
			'name' => 'Coordenação Pedagógica',
			'slug' => 'coordinator_' . uniqid(),
			'description' => 'Academic coordinators',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$coordinator_one_id = $this->haveInDatabase('users', [
			'name' => 'Coordenador Ativo',
			'email' => 'coord1_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $coordinator_one_id, 'role_id' => $coord_role_id]);

		$inactive_coord_id = $this->haveInDatabase('users', [
			'name' => 'Coordenador Inativo',
			'email' => 'coord2_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 0,
			'created_at' => $now,
			'updated_at' => $now,
		]);
		$this->haveInDatabase('user_roles', ['user_id' => $inactive_coord_id, 'role_id' => $coord_role_id]);

		$response = $this->actingAs([
			'user_id' => $admin_id,
			'user_name' => 'Admin',
			'user_email' => 'admin@ioedu.com.br',
			'user_role' => 'admin',
			'is_admin' => true,
			'logged_in' => true,
		])->post('admin/avisos/novo', [
			'title' => 'Reunião Pedagógica Mensal',
			'body' => 'Pauta enviada para revisão.',
			'priority' => 'normal',
			'target_type' => 'admin_role',
			'target_role_id' => $coord_role_id,
		]);

		$response->assertRedirect('admin/avisos');

		$announcement_id = (int) $this->grabFromDatabase('announcements', 'id', [
			'title' => 'Reunião Pedagógica Mensal',
		]);

		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $coordinator_one_id,
			'read_at' => null,
		]);
		$this->dontSeeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $inactive_coord_id,
		]);
	}
}
