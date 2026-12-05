<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_announcements_tables extends CI_Migration
{
	public function up()
	{
		// 1. announcements
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'sender_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'title' => [
				'type' => 'VARCHAR',
				'constraint' => 200,
				'null' => FALSE,
			],
			'body' => [
				'type' => 'TEXT',
				'null' => FALSE,
			],
			'priority' => [
				'type' => 'VARCHAR',
				'constraint' => 20,
				'default' => 'normal',
				'null' => FALSE,
			],
			'target_type' => [
				'type' => 'VARCHAR',
				'constraint' => 40,
				'null' => FALSE,
			],
			'target_course_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'target_class_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'target_role_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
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
		$this->dbforge->create_table('announcements', TRUE);

		$this->db->query("ALTER TABLE `announcements`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD INDEX `idx_announcements_deleted_created` (`deleted_at`, `created_at`),
			ADD INDEX `idx_announcements_sender_id` (`sender_id`),
			ADD INDEX `idx_announcements_target_course_id` (`target_course_id`),
			ADD INDEX `idx_announcements_target_class_id` (`target_class_id`),
			ADD INDEX `idx_announcements_target_role_id` (`target_role_id`),
			ADD INDEX `idx_announcements_target_type` (`target_type`)");

		// 2. announcement_recipients
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'announcement_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'recipient_user_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'read_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('announcement_recipients', TRUE);

		$this->db->query("ALTER TABLE `announcement_recipients`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_announcement_recipient` (`announcement_id`, `recipient_user_id`),
			ADD INDEX `idx_announcement_recipients_unread` (`recipient_user_id`, `read_at`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('announcement_recipients', TRUE);
		$this->dbforge->drop_table('announcements', TRUE);
	}
}
