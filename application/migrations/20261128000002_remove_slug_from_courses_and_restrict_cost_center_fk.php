<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Remove_slug_from_courses_and_restrict_cost_center_fk extends CI_Migration
{
	public function up()
	{
		if ($this->db->field_exists('slug', 'courses')) {
			$this->dbforge->drop_column('courses', 'slug');
		}

		$this->db->query("ALTER TABLE `products` DROP FOREIGN KEY `fk_prod_cost_center`");
		$this->db->query("ALTER TABLE `products`
			ADD CONSTRAINT `fk_prod_cost_center`
			FOREIGN KEY (`cost_center_id`)
			REFERENCES `cost_centers` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `products` DROP FOREIGN KEY `fk_prod_cost_center`");
		$this->db->query("ALTER TABLE `products`
			ADD CONSTRAINT `fk_prod_cost_center`
			FOREIGN KEY (`cost_center_id`)
			REFERENCES `cost_centers` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");

		if (!$this->db->field_exists('slug', 'courses')) {
			$this->dbforge->add_column('courses', [
				'slug' => [
					'type' => 'VARCHAR',
					'constraint' => 255,
					'unique' => TRUE,
					'after' => 'title',
				],
			]);
		}
	}
}
