<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_auth_provider_settings extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'provider' => [
				'type' => 'VARCHAR',
				'constraint' => 30,
				'null' => FALSE,
			],
			'is_enabled' => [
				'type' => 'TINYINT',
				'constraint' => 1,
				'default' => 0,
				'null' => FALSE,
			],
			'client_id' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => TRUE,
			],
			'client_secret_encrypted' => [
				'type' => 'TEXT',
				'null' => TRUE,
			],
			'tenant_id' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => TRUE,
			],
			'allow_auto_register' => [
				'type' => 'TINYINT',
				'constraint' => 1,
				'default' => 0,
				'null' => FALSE,
			],
			'settings_json' => [
				'type' => 'TEXT',
				'null' => TRUE,
			],
			'updated_by' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'updated_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'deleted_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('auth_provider_settings', TRUE);

		$this->db->query("ALTER TABLE `auth_provider_settings`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_auth_provider_settings_provider` (`provider`),
			ADD INDEX `idx_auth_provider_settings_deleted_at` (`deleted_at`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('auth_provider_settings', TRUE);
	}
}
