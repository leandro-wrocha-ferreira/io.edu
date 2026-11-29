<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_course_classes extends CI_Migration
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
			'course_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
			],
			'name' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
			],
			'description' => [
				'type' => 'TEXT',
				'null' => TRUE,
			],
			'status' => [
				'type' => 'ENUM("draft","open_enrollment","in_progress","completed","cancelled")',
				'default' => 'draft',
			],
			'enrollment_limit_type' => [
				'type' => 'ENUM("unlimited","limited")',
				'default' => 'unlimited',
			],
			'max_students' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'enrollment_starts_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'enrollment_ends_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'starts_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'ends_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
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
		$this->dbforge->add_key('course_id');
		$this->dbforge->add_key('status');
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('course_classes', TRUE);
	}

	public function down()
	{
		$this->dbforge->drop_table('course_classes', TRUE);
	}
}
