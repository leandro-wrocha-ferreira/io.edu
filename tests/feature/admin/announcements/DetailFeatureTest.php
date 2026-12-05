<?php

namespace tests\feature\admin\announcements;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for admin announcement audit detail view.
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
		$response = $this->get('admin/avisos/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot access announcement audit detail page.
	 *
	 * @return void
	 */
	public function test_student_cannot_access_announcement_audit_detail(): void
	{
		$response = $this->actingAsStudent()->get('admin/avisos/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that viewing audit detail displays recipient statuses without altering unread records.
	 *
	 * @return void
	 */
	public function test_admin_can_view_detail_without_marking_recipients_as_read(): void
	{
		$admin_id = (int) $this->grabFromDatabase('users', 'id', ['email' => 'admin@ioedu.com.br']);
		$now = date('Y-m-d H:i:s');

		$reader_id = $this->haveInDatabase('users', [
			'name' => 'Maria Leitora',
			'email' => 'maria_leitora_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$unread_user_id = $this->haveInDatabase('users', [
			'name' => 'Carlos Pendente',
			'email' => 'carlos_pendente_' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('123456', PASSWORD_BCRYPT),
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$announcement_id = $this->haveInDatabase('announcements', [
			'sender_id' => $admin_id,
			'title' => 'Auditoria de Leitura',
			'body' => 'Conteúdo completo da auditoria.',
			'priority' => 'normal',
			'target_type' => 'all_students',
			'created_at' => $now,
			'updated_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $reader_id,
			'read_at' => $now,
			'created_at' => $now,
		]);

		$this->haveInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $unread_user_id,
			'read_at' => null,
			'created_at' => $now,
		]);

		$response = $this->actingAsAdmin()->get('admin/avisos/' . $announcement_id);

		$response->assertOk();
		$response->assertSee('<title>Auditoria de Leitura</title>');

		// Audit page must never auto-mark recipients as read
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $unread_user_id,
			'read_at' => null,
		]);
		$this->seeInDatabase('announcement_recipients', [
			'announcement_id' => $announcement_id,
			'recipient_user_id' => $reader_id,
			'read_at' => $now,
		]);
	}

	/**
	 * Test requesting a nonexistent announcement returns 404.
	 *
	 * @return void
	 */
	public function test_nonexistent_announcement_returns_404(): void
	{
		$response = $this->actingAsAdmin()->withHeader('X-App-Json', 'application/json')->get('admin/avisos/999999');

		$response->assertStatus(404);
	}

	/**
	 * Test HTML request for nonexistent announcement redirects with error flash.
	 *
	 * @return void
	 */
	public function test_nonexistent_announcement_html_redirects_with_error(): void
	{
		$response = $this->actingAsAdmin()->get('admin/avisos/999999');

		$response->assertStatus(302);
		$response->assertSessionHas('error');
	}
}
