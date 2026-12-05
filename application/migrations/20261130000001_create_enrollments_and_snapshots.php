<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_enrollments_and_snapshots extends CI_Migration
{
	public function up()
	{
		// 1. enrollments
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
			'class_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'order_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'subscription_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'origin' => [
				'type' => 'ENUM("free","one_time","subscription","manual")',
				'null' => FALSE,
			],
			'status' => [
				'type' => 'ENUM("pending_payment","active","suspended","expired","canceled","refunded")',
				'default' => 'pending_payment',
				'null' => FALSE,
			],
			'starts_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'expires_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'activated_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'suspended_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'canceled_at' => [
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
			'deleted_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key(['user_id', 'course_id', 'status']);
		$this->dbforge->add_key(['class_id', 'status']);
		$this->dbforge->add_key('order_id');
		$this->dbforge->add_key('subscription_id');
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('enrollments', TRUE);
		$this->db->query("ALTER TABLE `enrollments`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

		// 2. enrollment_curriculum_snapshots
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
			'course_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'class_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'snapshot_version' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'default' => 1,
				'null' => FALSE,
			],
			'total_required_modules' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'default' => 0,
				'null' => FALSE,
			],
			'total_required_lessons' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'default' => 0,
				'null' => FALSE,
			],
			'total_required_blocks' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'default' => 0,
				'null' => FALSE,
			],
			'curriculum_snapshot' => [
				'type' => 'JSON',
				'null' => FALSE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('course_id');
		$this->dbforge->create_table('enrollment_curriculum_snapshots', TRUE);
		$this->db->query("ALTER TABLE `enrollment_curriculum_snapshots`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_enroll_snap_enrollment` (`enrollment_id`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('enrollment_curriculum_snapshots', TRUE);
		$this->dbforge->drop_table('enrollments', TRUE);
	}
}
