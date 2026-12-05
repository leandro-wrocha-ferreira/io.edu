<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_enrollments_and_snapshots_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `enrollments`
			ADD CONSTRAINT `fk_enrollments_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_enrollments_course_id`
			FOREIGN KEY (`course_id`)
			REFERENCES `courses` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_enrollments_class_id`
			FOREIGN KEY (`class_id`)
			REFERENCES `course_classes` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `enrollment_curriculum_snapshots`
			ADD CONSTRAINT `fk_enroll_snap_enrollment_id`
			FOREIGN KEY (`enrollment_id`)
			REFERENCES `enrollments` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_enroll_snap_course_id`
			FOREIGN KEY (`course_id`)
			REFERENCES `courses` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `enrollment_curriculum_snapshots`
			DROP FOREIGN KEY `fk_enroll_snap_course_id`,
			DROP FOREIGN KEY `fk_enroll_snap_enrollment_id`");

		$this->db->query("ALTER TABLE `enrollments`
			DROP FOREIGN KEY `fk_enrollments_class_id`,
			DROP FOREIGN KEY `fk_enrollments_course_id`,
			DROP FOREIGN KEY `fk_enrollments_user_id`");
	}
}
