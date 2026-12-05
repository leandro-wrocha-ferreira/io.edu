<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_user_social_identities extends CI_Migration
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
			'user_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'provider' => [
				'type' => 'VARCHAR',
				'constraint' => 30,
				'null' => FALSE,
			],
			'provider_user_id' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => FALSE,
			],
			'provider_email' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => FALSE,
			],
			'last_login_at' => [
				'type' => 'DATETIME',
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
		$this->dbforge->create_table('user_social_identities', TRUE);

		$this->db->query("ALTER TABLE `user_social_identities`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_social_provider_subject` (`provider`, `provider_user_id`),
			ADD INDEX `idx_social_user_provider` (`user_id`, `provider`),
			ADD INDEX `idx_social_deleted_at` (`deleted_at`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('user_social_identities', TRUE);
	}
}
