<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_password_reset_tokens_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `password_reset_tokens`
			ADD CONSTRAINT `fk_password_reset_tokens_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `password_reset_tokens`
			DROP FOREIGN KEY `fk_password_reset_tokens_user_id`");
	}
}
