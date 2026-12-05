<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_cart_and_order_items_tables extends CI_Migration
{
	public function up()
	{
		// 1. carts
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
			'status' => [
				'type' => 'ENUM("active","converted","abandoned")',
				'default' => 'active',
				'null' => FALSE,
			],
			'converted_at' => [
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
		$this->dbforge->add_key(['user_id', 'status']);
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('carts', TRUE);
		$this->db->query("ALTER TABLE `carts`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

		// 2. cart_items
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'cart_id' => [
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
			'product_id' => [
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
		$this->dbforge->create_table('cart_items', TRUE);
		$this->db->query("ALTER TABLE `cart_items`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_cart_items_cart_course` (`cart_id`, `course_id`)");

		// 3. order_items
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'order_id' => [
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
			'product_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'product_price_version_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'cost_center_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'amount_in_cents' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'default' => 0,
				'null' => FALSE,
			],
			'currency' => [
				'type' => 'VARCHAR',
				'constraint' => 3,
				'default' => 'BRL',
				'null' => FALSE,
			],
			'commercial_snapshot' => [
				'type' => 'JSON',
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
		$this->dbforge->add_key('order_id');
		$this->dbforge->create_table('order_items', TRUE);
		$this->db->query("ALTER TABLE `order_items`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

		// 4. Alter orders for multi-item cart checkout
		$this->db->query("ALTER TABLE `orders`
			ADD COLUMN `cart_id` INT(10) UNSIGNED NULL AFTER `user_id`,
			ADD COLUMN `checkout_batch_reference` VARCHAR(64) NULL AFTER `reference_id`,
			MODIFY COLUMN `course_id` INT(10) UNSIGNED NULL,
			MODIFY COLUMN `product_id` INT(10) UNSIGNED NULL,
			ADD INDEX `idx_orders_batch_ref` (`checkout_batch_reference`)");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `orders`
			DROP INDEX `idx_orders_batch_ref`,
			MODIFY COLUMN `product_id` INT(10) UNSIGNED NOT NULL,
			MODIFY COLUMN `course_id` INT(10) UNSIGNED NOT NULL,
			DROP COLUMN `checkout_batch_reference`,
			DROP COLUMN `cart_id`");

		$this->dbforge->drop_table('order_items', TRUE);
		$this->dbforge->drop_table('cart_items', TRUE);
		$this->dbforge->drop_table('carts', TRUE);
	}
}
