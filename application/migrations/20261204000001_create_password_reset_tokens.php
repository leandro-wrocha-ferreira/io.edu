<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_password_reset_tokens extends CI_Migration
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
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'updated_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('password_reset_tokens', TRUE);

		$this->db->query("ALTER TABLE `password_reset_tokens`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_password_reset_tokens_token_hash` (`token_hash`),
			ADD INDEX `idx_password_reset_tokens_user_id` (`user_id`),
			ADD INDEX `idx_password_reset_tokens_expires_at` (`expires_at`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('password_reset_tokens', TRUE);
	}
}
