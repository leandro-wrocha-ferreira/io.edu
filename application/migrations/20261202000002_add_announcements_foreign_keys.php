<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_announcements_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `announcements`
			ADD CONSTRAINT `fk_announcements_sender_id`
			FOREIGN KEY (`sender_id`)
			REFERENCES `users` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_announcements_target_course_id`
			FOREIGN KEY (`target_course_id`)
			REFERENCES `courses` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_announcements_target_class_id`
			FOREIGN KEY (`target_class_id`)
			REFERENCES `course_classes` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_announcements_target_role_id`
			FOREIGN KEY (`target_role_id`)
			REFERENCES `roles` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `announcement_recipients`
			ADD CONSTRAINT `fk_announcement_recipients_announcement_id`
			FOREIGN KEY (`announcement_id`)
			REFERENCES `announcements` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_announcement_recipients_recipient_user_id`
			FOREIGN KEY (`recipient_user_id`)
			REFERENCES `users` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `announcement_recipients`
			DROP FOREIGN KEY `fk_announcement_recipients_recipient_user_id`,
			DROP FOREIGN KEY `fk_announcement_recipients_announcement_id`");

		$this->db->query("ALTER TABLE `announcements`
			DROP FOREIGN KEY `fk_announcements_target_role_id`,
			DROP FOREIGN KEY `fk_announcements_target_class_id`,
			DROP FOREIGN KEY `fk_announcements_target_course_id`,
			DROP FOREIGN KEY `fk_announcements_sender_id`");
	}
}
