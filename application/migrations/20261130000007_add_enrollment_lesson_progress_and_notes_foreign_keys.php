<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_enrollment_lesson_progress_and_notes_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `enrollment_lesson_progress`
			ADD CONSTRAINT `fk_enrollment_lesson_progress_enrollment_id`
			FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `enrollment_lesson_progress`
			ADD CONSTRAINT `fk_enrollment_lesson_progress_lesson_id`
			FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `enrollment_lesson_notes`
			ADD CONSTRAINT `fk_enrollment_lesson_notes_enrollment_id`
			FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `enrollment_lesson_notes`
			ADD CONSTRAINT `fk_enrollment_lesson_notes_lesson_id`
			FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `enrollment_lesson_notes` DROP FOREIGN KEY `fk_enrollment_lesson_notes_lesson_id`");
		$this->db->query("ALTER TABLE `enrollment_lesson_notes` DROP FOREIGN KEY `fk_enrollment_lesson_notes_enrollment_id`");
		$this->db->query("ALTER TABLE `enrollment_lesson_progress` DROP FOREIGN KEY `fk_enrollment_lesson_progress_lesson_id`");
		$this->db->query("ALTER TABLE `enrollment_lesson_progress` DROP FOREIGN KEY `fk_enrollment_lesson_progress_enrollment_id`");
	}
}
