<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_certificates_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `certificates`
			ADD CONSTRAINT `fk_certificates_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_certificates_course_id`
			FOREIGN KEY (`course_id`)
			REFERENCES `courses` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_certificates_enrollment_id`
			FOREIGN KEY (`enrollment_id`)
			REFERENCES `enrollments` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `certificates`
			DROP FOREIGN KEY `fk_certificates_enrollment_id`,
			DROP FOREIGN KEY `fk_certificates_course_id`,
			DROP FOREIGN KEY `fk_certificates_user_id`");
	}
}
