<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Alter_users_nullable_password extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `users` MODIFY `password` VARCHAR(255) NULL");
	}

	public function down()
	{
		$this->db->query("UPDATE `users` SET `password` = '' WHERE `password` IS NULL");
		$this->db->query("ALTER TABLE `users` MODIFY `password` VARCHAR(255) NOT NULL");
	}
}
