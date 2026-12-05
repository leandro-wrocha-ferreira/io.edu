<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_user_email_verifications_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `user_email_verifications`
			ADD CONSTRAINT `fk_user_email_verifications_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `user_email_verifications`
			DROP FOREIGN KEY `fk_user_email_verifications_user_id`");
	}
}
