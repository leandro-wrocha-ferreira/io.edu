<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Seed_notification_permissions extends CI_Migration
{
	public function up()
	{
		$admin_role = $this->db->get_where('roles', ['slug' => 'admin'])->row();
		$admin_role_id = $admin_role ? (int) $admin_role->id : null;

		$permissions = [
			[
				'name' => 'Visualizar Avisos',
				'slug' => 'notifications.view',
				'description' => 'Permite visualizar o histórico de avisos enviados e o status de leitura dos destinatários',
			],
			[
				'name' => 'Enviar Avisos',
				'slug' => 'notifications.create',
				'description' => 'Permite criar e disparar avisos para alunos, turmas e perfis administrativos',
			],
			[
				'name' => 'Excluir Avisos',
				'slug' => 'notifications.delete',
				'description' => 'Permite excluir logicamente avisos enviados no mural',
			],
		];

		foreach ($permissions as $permission) {
			$existing = $this->db->get_where('permissions', ['slug' => $permission['slug']])->row();
			if ($existing) {
				$permission_id = (int) $existing->id;
			} else {
				$this->db->insert('permissions', $permission);
				$permission_id = (int) $this->db->insert_id();
			}

			if ($admin_role_id !== null) {
				$role_permission = $this->db->get_where('role_permissions', [
					'role_id' => $admin_role_id,
					'permission_id' => $permission_id,
				])->row();

				if (!$role_permission) {
					$this->db->insert('role_permissions', [
						'role_id' => $admin_role_id,
						'permission_id' => $permission_id,
					]);
				}
			}
		}
	}

	public function down()
	{
		$slugs = [
			'notifications.view',
			'notifications.create',
			'notifications.delete',
		];

		$this->db->where_in('slug', $slugs);
		$permissions = $this->db->get('permissions')->result_array();

		if (!empty($permissions)) {
			$permission_ids = array_column($permissions, 'id');
			$this->db->where_in('permission_id', $permission_ids)->delete('role_permissions');
			$this->db->where_in('id', $permission_ids)->delete('permissions');
		}
	}
}
