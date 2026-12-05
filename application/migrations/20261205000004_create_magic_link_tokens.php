<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_magic_link_tokens extends CI_Migration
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
			'email' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => FALSE,
			],
			'token_hash' => [
				'type' => 'CHAR',
				'constraint' => 64,
				'null' => FALSE,
			],
			'expires_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'used_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'requested_ip' => [
				'type' => 'VARCHAR',
				'constraint' => 45,
				'null' => TRUE,
			],
			'user_agent' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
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
		$this->dbforge->create_table('magic_link_tokens', TRUE);

		$this->db->query("ALTER TABLE `magic_link_tokens`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_magic_link_token_hash` (`token_hash`),
			ADD INDEX `idx_magic_link_email_expires` (`email`, `expires_at`),
			ADD INDEX `idx_magic_link_deleted_at` (`deleted_at`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('magic_link_tokens', TRUE);
	}
}
