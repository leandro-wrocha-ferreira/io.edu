<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_postal_codes extends CI_Migration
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
			'postal_code' => [
				'type' => 'VARCHAR',
				'constraint' => 8,
				'null' => FALSE,
			],
			'street' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => TRUE,
			],
			'neighborhood' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => TRUE,
			],
			'city' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => TRUE,
			],
			'state' => [
				'type' => 'VARCHAR',
				'constraint' => 2,
				'null' => TRUE,
			],
			'source' => [
				'type' => 'ENUM("viacep","manual")',
				'default' => 'viacep',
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
		$this->dbforge->create_table('postal_codes', TRUE);
		$this->db->query("ALTER TABLE `postal_codes`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_postal_codes_code` (`postal_code`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('postal_codes', TRUE);
	}
}
