<?php

namespace tests\feature\admin\roles;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for role deletion route.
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
		$response = $this->get('admin/perfis/excluir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot delete roles and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_delete_role(): void
	{
		$response = $this->actingAsStudent()->get('admin/perfis/excluir/1');

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can delete a role successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_delete_role_successfully(): void
	{
		$slug_to_delete = 'perfil_del_' . time();
		$role_id = $this->haveInDatabase('roles', [
			'name' => 'Perfil Para Deletar',
			'slug' => $slug_to_delete,
			'created_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->actingAsAdmin()->get('admin/perfis/excluir/' . $role_id);

		$response->assertRedirect('admin/perfis');
	}
}
