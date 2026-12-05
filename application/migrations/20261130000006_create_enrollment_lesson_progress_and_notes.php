<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_enrollment_lesson_progress_and_notes extends CI_Migration
{
	public function up()
	{
		// 1. enrollment_lesson_progress
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'enrollment_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'lesson_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'is_completed' => [
				'type' => 'TINYINT',
				'constraint' => 1,
				'unsigned' => TRUE,
				'default' => 0,
				'null' => FALSE,
			],
			'completed_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'watched_seconds' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'default' => 0,
				'null' => FALSE,
			],
			'last_accessed_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'updated_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('enrollment_id');
		$this->dbforge->add_key('lesson_id');
		$this->dbforge->create_table('enrollment_lesson_progress', TRUE);

		$this->db->query("ALTER TABLE `enrollment_lesson_progress`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

		$this->db->query("ALTER TABLE `enrollment_lesson_progress`
			ADD UNIQUE KEY `uq_enrollment_lesson_progress` (`enrollment_id`, `lesson_id`)");

		// 2. enrollment_lesson_notes
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'enrollment_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'lesson_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'content' => [
				'type' => 'LONGTEXT',
				'null' => FALSE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'updated_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('enrollment_id');
		$this->dbforge->add_key('lesson_id');
		$this->dbforge->create_table('enrollment_lesson_notes', TRUE);

		$this->db->query("ALTER TABLE `enrollment_lesson_notes`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

		$this->db->query("ALTER TABLE `enrollment_lesson_notes`
			ADD UNIQUE KEY `uq_enrollment_lesson_notes` (`enrollment_id`, `lesson_id`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('enrollment_lesson_notes', TRUE);
		$this->dbforge->drop_table('enrollment_lesson_progress', TRUE);
	}
}
