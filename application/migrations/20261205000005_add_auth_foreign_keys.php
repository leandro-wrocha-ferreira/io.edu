<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_auth_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `auth_provider_settings`
			ADD CONSTRAINT `fk_auth_provider_settings_updated_by`
			FOREIGN KEY (`updated_by`)
			REFERENCES `users` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `user_social_identities`
			ADD CONSTRAINT `fk_user_social_identities_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `user_social_identities`
			DROP FOREIGN KEY `fk_user_social_identities_user_id`");

		$this->db->query("ALTER TABLE `auth_provider_settings`
			DROP FOREIGN KEY `fk_auth_provider_settings_updated_by`");
	}
}
