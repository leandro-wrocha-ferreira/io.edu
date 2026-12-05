<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_jobs_and_failed_jobs extends CI_Migration
{
	public function up()
	{
		// 1. jobs
		$this->dbforge->add_field([
			'id' => [
				'type' => 'BIGINT',
				'constraint' => 20,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'queue' => [
				'type' => 'VARCHAR',
				'constraint' => 32,
				'default' => 'default',
				'null' => FALSE,
			],
			'job_class' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => FALSE,
			],
			'payload' => [
				'type' => 'JSON',
				'null' => FALSE,
			],
			'attempts' => [
				'type' => 'SMALLINT',
				'constraint' => 5,
				'unsigned' => TRUE,
				'default' => 0,
				'null' => FALSE,
			],
			'max_attempts' => [
				'type' => 'SMALLINT',
				'constraint' => 5,
				'unsigned' => TRUE,
				'default' => 3,
				'null' => FALSE,
			],
			'last_error' => [
				'type' => 'TEXT',
				'null' => TRUE,
			],
			'available_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'reserved_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('jobs', TRUE);

		$this->db->query("ALTER TABLE `jobs`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			ADD KEY `idx_jobs_claim` (`queue`, `reserved_at`, `available_at`, `id`),
			ADD KEY `idx_jobs_reserved_at` (`reserved_at`)");

		// 2. failed_jobs
		$this->dbforge->add_field([
			'id' => [
				'type' => 'BIGINT',
				'constraint' => 20,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'original_job_id' => [
				'type' => 'BIGINT',
				'constraint' => 20,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'queue' => [
				'type' => 'VARCHAR',
				'constraint' => 32,
				'null' => FALSE,
			],
			'job_class' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => FALSE,
			],
			'payload' => [
				'type' => 'JSON',
				'null' => FALSE,
			],
			'attempts' => [
				'type' => 'SMALLINT',
				'constraint' => 5,
				'unsigned' => TRUE,
				'default' => 0,
				'null' => FALSE,
			],
			'exception' => [
				'type' => 'LONGTEXT',
				'null' => FALSE,
			],
			'failed_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
		]);

		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('failed_jobs', TRUE);

		$this->db->query("ALTER TABLE `failed_jobs`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			ADD KEY `idx_failed_jobs_queue_failed_at` (`queue`, `failed_at`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('failed_jobs', TRUE);
		$this->dbforge->drop_table('jobs', TRUE);
	}
}
