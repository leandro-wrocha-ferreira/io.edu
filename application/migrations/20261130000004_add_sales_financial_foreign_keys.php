<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_sales_financial_foreign_keys extends CI_Migration
{
	public function up()
	{
		$this->db->query("ALTER TABLE `payment_customers`
			ADD CONSTRAINT `fk_pay_cust_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_pay_cust_account_id`
			FOREIGN KEY (`payment_account_id`)
			REFERENCES `payment_accounts` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `orders`
			ADD CONSTRAINT `fk_orders_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_orders_course_id`
			FOREIGN KEY (`course_id`)
			REFERENCES `courses` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_orders_class_id`
			FOREIGN KEY (`class_id`)
			REFERENCES `course_classes` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_orders_product_id`
			FOREIGN KEY (`product_id`)
			REFERENCES `products` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_orders_price_version_id`
			FOREIGN KEY (`product_price_version_id`)
			REFERENCES `product_price_versions` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_orders_payment_config_id`
			FOREIGN KEY (`payment_configuration_id`)
			REFERENCES `payment_configurations` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_orders_payment_account_id`
			FOREIGN KEY (`payment_account_id`)
			REFERENCES `payment_accounts` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_orders_cost_center_id`
			FOREIGN KEY (`cost_center_id`)
			REFERENCES `cost_centers` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_orders_payment_customer_id`
			FOREIGN KEY (`payment_customer_id`)
			REFERENCES `payment_customers` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `subscriptions`
			ADD CONSTRAINT `fk_subs_order_id`
			FOREIGN KEY (`order_id`)
			REFERENCES `orders` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_subs_user_id`
			FOREIGN KEY (`user_id`)
			REFERENCES `users` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_subs_course_id`
			FOREIGN KEY (`course_id`)
			REFERENCES `courses` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_subs_class_id`
			FOREIGN KEY (`class_id`)
			REFERENCES `course_classes` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_subs_product_id`
			FOREIGN KEY (`product_id`)
			REFERENCES `products` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_subs_payment_config_id`
			FOREIGN KEY (`payment_configuration_id`)
			REFERENCES `payment_configurations` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_subs_payment_account_id`
			FOREIGN KEY (`payment_account_id`)
			REFERENCES `payment_accounts` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_subs_cost_center_id`
			FOREIGN KEY (`cost_center_id`)
			REFERENCES `cost_centers` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_subs_payment_customer_id`
			FOREIGN KEY (`payment_customer_id`)
			REFERENCES `payment_customers` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `subscription_cycles`
			ADD CONSTRAINT `fk_sub_cycles_subscription_id`
			FOREIGN KEY (`subscription_id`)
			REFERENCES `subscriptions` (`id`)
			ON DELETE CASCADE ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `charges`
			ADD CONSTRAINT `fk_charges_order_id`
			FOREIGN KEY (`order_id`)
			REFERENCES `orders` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_charges_subscription_id`
			FOREIGN KEY (`subscription_id`)
			REFERENCES `subscriptions` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_charges_cycle_id`
			FOREIGN KEY (`subscription_cycle_id`)
			REFERENCES `subscription_cycles` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_charges_payment_account_id`
			FOREIGN KEY (`payment_account_id`)
			REFERENCES `payment_accounts` (`id`)
			ON DELETE RESTRICT ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `payment_webhook_events`
			ADD CONSTRAINT `fk_webhook_payment_account_id`
			FOREIGN KEY (`payment_account_id`)
			REFERENCES `payment_accounts` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");

		$this->db->query("ALTER TABLE `enrollments`
			ADD CONSTRAINT `fk_enrollments_order_id`
			FOREIGN KEY (`order_id`)
			REFERENCES `orders` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE,
			ADD CONSTRAINT `fk_enrollments_subscription_id`
			FOREIGN KEY (`subscription_id`)
			REFERENCES `subscriptions` (`id`)
			ON DELETE SET NULL ON UPDATE CASCADE");
	}

	public function down()
	{
		$this->db->query("ALTER TABLE `enrollments`
			DROP FOREIGN KEY `fk_enrollments_subscription_id`,
			DROP FOREIGN KEY `fk_enrollments_order_id`");

		$this->db->query("ALTER TABLE `payment_webhook_events`
			DROP FOREIGN KEY `fk_webhook_payment_account_id`");

		$this->db->query("ALTER TABLE `charges`
			DROP FOREIGN KEY `fk_charges_payment_account_id`,
			DROP FOREIGN KEY `fk_charges_cycle_id`,
			DROP FOREIGN KEY `fk_charges_subscription_id`,
			DROP FOREIGN KEY `fk_charges_order_id`");

		$this->db->query("ALTER TABLE `subscription_cycles`
			DROP FOREIGN KEY `fk_sub_cycles_subscription_id`");

		$this->db->query("ALTER TABLE `subscriptions`
			DROP FOREIGN KEY `fk_subs_payment_customer_id`,
			DROP FOREIGN KEY `fk_subs_cost_center_id`,
			DROP FOREIGN KEY `fk_subs_payment_account_id`,
			DROP FOREIGN KEY `fk_subs_payment_config_id`,
			DROP FOREIGN KEY `fk_subs_product_id`,
			DROP FOREIGN KEY `fk_subs_class_id`,
			DROP FOREIGN KEY `fk_subs_course_id`,
			DROP FOREIGN KEY `fk_subs_user_id`,
			DROP FOREIGN KEY `fk_subs_order_id`");

		$this->db->query("ALTER TABLE `orders`
			DROP FOREIGN KEY `fk_orders_payment_customer_id`,
			DROP FOREIGN KEY `fk_orders_cost_center_id`,
			DROP FOREIGN KEY `fk_orders_payment_account_id`,
			DROP FOREIGN KEY `fk_orders_payment_config_id`,
			DROP FOREIGN KEY `fk_orders_price_version_id`,
			DROP FOREIGN KEY `fk_orders_product_id`,
			DROP FOREIGN KEY `fk_orders_class_id`,
			DROP FOREIGN KEY `fk_orders_course_id`,
			DROP FOREIGN KEY `fk_orders_user_id`");

		$this->db->query("ALTER TABLE `payment_customers`
			DROP FOREIGN KEY `fk_pay_cust_account_id`,
			DROP FOREIGN KEY `fk_pay_cust_user_id`");
	}
}
