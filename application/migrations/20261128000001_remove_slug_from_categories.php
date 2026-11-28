<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Remove_slug_from_categories extends CI_Migration
{
	public function up()
	{
		if ($this->db->field_exists('slug', 'categories')) {
			$this->dbforge->drop_column('categories', 'slug');
		}
	}

	public function down()
	{
		if (!$this->db->field_exists('slug', 'categories')) {
			$this->dbforge->add_column('categories', [
				'slug' => [
					'type' => 'VARCHAR',
					'constraint' => 180,
					'unique' => TRUE,
					'after' => 'name',
				],
			]);
		}
	}
}
