<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_certificates extends CI_Migration
{
	public function up()
	{
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'user_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'course_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'enrollment_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'validation_code' => [
				'type' => 'VARCHAR',
				'constraint' => 32,
				'null' => FALSE,
			],
			'student_name_snapshot' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => FALSE,
			],
			'course_title_snapshot' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => FALSE,
			],
			'workload_hours_snapshot' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'institution_name_snapshot' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => FALSE,
			],
			'completed_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'issued_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'updated_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'deleted_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('certificates', TRUE);

		$this->db->query("ALTER TABLE `certificates`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_certificates_validation_code` (`validation_code`),
			ADD UNIQUE KEY `uq_certificates_enrollment_id` (`enrollment_id`),
			ADD INDEX `idx_certificates_user_id` (`user_id`),
			ADD INDEX `idx_certificates_course_id` (`course_id`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('certificates', TRUE);
	}
}
