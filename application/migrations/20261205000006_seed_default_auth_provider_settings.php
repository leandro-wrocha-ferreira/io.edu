<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Seed_default_auth_provider_settings extends CI_Migration
{
	public function up()
	{
		$providers = [
			[
				'provider' => 'password',
				'is_enabled' => 1,
				'client_id' => NULL,
				'client_secret_encrypted' => NULL,
				'tenant_id' => NULL,
				'allow_auto_register' => 0,
				'settings_json' => NULL,
			],
			[
				'provider' => 'magic_link',
				'is_enabled' => 1,
				'client_id' => NULL,
				'client_secret_encrypted' => NULL,
				'tenant_id' => NULL,
				'allow_auto_register' => 0,
				'settings_json' => '{"ttl_minutes":15,"allow_auto_register":false}',
			],
			[
				'provider' => 'google',
				'is_enabled' => 0,
				'client_id' => NULL,
				'client_secret_encrypted' => NULL,
				'tenant_id' => NULL,
				'allow_auto_register' => 0,
				'settings_json' => NULL,
			],
			[
				'provider' => 'microsoft',
				'is_enabled' => 0,
				'client_id' => NULL,
				'client_secret_encrypted' => NULL,
				'tenant_id' => 'common',
				'allow_auto_register' => 0,
				'settings_json' => NULL,
			],
		];

		foreach ($providers as $provider_data) {
			$existing = $this->db->get_where('auth_provider_settings', ['provider' => $provider_data['provider']])->row();
			if (!$existing) {
				$this->db->insert('auth_provider_settings', $provider_data);
			}
		}

		$admin_role = $this->db->get_where('roles', ['slug' => 'admin'])->row();
		$admin_role_id = $admin_role ? (int) $admin_role->id : null;

		$permissions = [
			[
				'name' => 'Visualizar Configurações de Autenticação',
				'slug' => 'auth_settings.view',
				'description' => 'Permite visualizar os métodos de autenticação e SSO configurados na plataforma',
			],
			[
				'name' => 'Editar Configurações de Autenticação',
				'slug' => 'auth_settings.edit',
				'description' => 'Permite editar provedores, credenciais OAuth2 e configurações de link mágico',
			],
		];

		foreach ($permissions as $permission) {
			$existing_perm = $this->db->get_where('permissions', ['slug' => $permission['slug']])->row();
			if ($existing_perm) {
				$permission_id = (int) $existing_perm->id;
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
		$this->db->where_in('provider', ['password', 'magic_link', 'google', 'microsoft']);
		$this->db->delete('auth_provider_settings');

		$slugs = ['auth_settings.view', 'auth_settings.edit'];
		$this->db->where_in('slug', $slugs);
		$permissions = $this->db->get('permissions')->result_array();

		if (!empty($permissions)) {
			$permission_ids = array_column($permissions, 'id');
			$this->db->where_in('permission_id', $permission_ids)->delete('role_permissions');
			$this->db->where_in('id', $permission_ids)->delete('permissions');
		}
	}
}
