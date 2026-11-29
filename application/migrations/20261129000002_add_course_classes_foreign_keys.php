<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_course_classes_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query('ALTER TABLE `course_classes` ADD CONSTRAINT `fk_course_classes_course_id` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE');
	}

	public function down()
	{
		$this->db->query('ALTER TABLE `course_classes` DROP FOREIGN KEY `fk_course_classes_course_id`');
	}
}
