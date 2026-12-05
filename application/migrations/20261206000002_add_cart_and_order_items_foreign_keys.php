<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_cart_and_order_items_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `carts`
			ADD CONSTRAINT `fk_carts_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `cart_items`
			ADD CONSTRAINT `fk_cart_items_cart_id`
			FOREIGN KEY (`cart_id`)
			REFERENCES `carts` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_cart_items_course_id`
			FOREIGN KEY (`course_id`)
			REFERENCES `courses` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_cart_items_product_id`
			FOREIGN KEY (`product_id`)
			REFERENCES `products` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_cart_items_class_id`
			FOREIGN KEY (`class_id`)
			REFERENCES `course_classes` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `order_items`
			ADD CONSTRAINT `fk_order_items_order_id`
			FOREIGN KEY (`order_id`)
			REFERENCES `orders` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_order_items_course_id`
			FOREIGN KEY (`course_id`)
			REFERENCES `courses` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_order_items_class_id`
			FOREIGN KEY (`class_id`)
			REFERENCES `course_classes` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_order_items_product_id`
			FOREIGN KEY (`product_id`)
			REFERENCES `products` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_order_items_price_version_id`
			FOREIGN KEY (`product_price_version_id`)
			REFERENCES `product_price_versions` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_order_items_cost_center_id`
			FOREIGN KEY (`cost_center_id`)
			REFERENCES `cost_centers` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `orders`
			ADD CONSTRAINT `fk_orders_cart_id`
			FOREIGN KEY (`cart_id`)
			REFERENCES `carts` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `orders`
			DROP FOREIGN KEY `fk_orders_cart_id`");

		$this->db->query("ALTER TABLE `order_items`
			DROP FOREIGN KEY `fk_order_items_cost_center_id`,
			DROP FOREIGN KEY `fk_order_items_price_version_id`,
			DROP FOREIGN KEY `fk_order_items_product_id`,
			DROP FOREIGN KEY `fk_order_items_class_id`,
			DROP FOREIGN KEY `fk_order_items_course_id`,
			DROP FOREIGN KEY `fk_order_items_order_id`");

		$this->db->query("ALTER TABLE `cart_items`
			DROP FOREIGN KEY `fk_cart_items_class_id`,
			DROP FOREIGN KEY `fk_cart_items_product_id`,
			DROP FOREIGN KEY `fk_cart_items_course_id`,
			DROP FOREIGN KEY `fk_cart_items_cart_id`");

		$this->db->query("ALTER TABLE `carts`
			DROP FOREIGN KEY `fk_carts_user_id`");
	}
}
