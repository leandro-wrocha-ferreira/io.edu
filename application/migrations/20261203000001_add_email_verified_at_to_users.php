<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_email_verified_at_to_users extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_column('users', [
			'email_verified_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
				'after' => 'is_active',
			],
		]);

		$this->db->query('ALTER TABLE `users` ADD INDEX `idx_users_email_verified_at` (`email_verified_at`)');
		$this->db->query('UPDATE `users` SET `email_verified_at` = COALESCE(`created_at`, NOW()) WHERE `email_verified_at` IS NULL');
	}

	public function down()
	{
		$this->db->query('ALTER TABLE `users` DROP INDEX `idx_users_email_verified_at`');
		$this->dbforge->drop_column('users', 'email_verified_at');
	}
}
