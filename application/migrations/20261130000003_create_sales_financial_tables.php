<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Create_sales_financial_tables extends CI_Migration
{
	public function up()
	{
		// 1. payment_customers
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
			'payment_account_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'provider_customer_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'document_number' => [
				'type' => 'VARCHAR',
				'constraint' => 20,
				'null' => FALSE,
			],
			'mobile_phone' => [
				'type' => 'VARCHAR',
				'constraint' => 20,
				'null' => TRUE,
			],
			'postal_code' => [
				'type' => 'VARCHAR',
				'constraint' => 12,
				'null' => TRUE,
			],
			'street' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => TRUE,
			],
			'address_number' => [
				'type' => 'VARCHAR',
				'constraint' => 30,
				'null' => TRUE,
			],
			'address_complement' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => TRUE,
			],
			'neighborhood' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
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
		$this->dbforge->add_key('provider_customer_id');
		$this->dbforge->create_table('payment_customers', TRUE);
		$this->db->query("ALTER TABLE `payment_customers`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_pay_cust_user_account` (`user_id`, `payment_account_id`)");

		// 2. orders
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'reference_id' => [
				'type' => 'VARCHAR',
				'constraint' => 64,
				'null' => FALSE,
			],
			'idempotency_key' => [
				'type' => 'VARCHAR',
				'constraint' => 64,
				'null' => FALSE,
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
			'payment_configuration_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'payment_account_id' => [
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
			'payment_customer_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'billing_model' => [
				'type' => 'ENUM("one_time","subscription","free")',
				'null' => FALSE,
			],
			'payment_method' => [
				'type' => 'ENUM("pix","boleto","credit_card","free")',
				'null' => FALSE,
			],
			'installments' => [
				'type' => 'TINYINT',
				'constraint' => 3,
				'unsigned' => TRUE,
				'default' => 1,
				'null' => FALSE,
			],
			'amount_in_cents' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'currency' => [
				'type' => 'VARCHAR',
				'constraint' => 3,
				'default' => 'BRL',
				'null' => FALSE,
			],
			'status' => [
				'type' => 'ENUM("pending","paid","partially_paid","failed","canceled","refunded","partially_refunded")',
				'default' => 'pending',
				'null' => FALSE,
			],
			'provider_order_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'provider_slug' => [
				'type' => 'VARCHAR',
				'constraint' => 50,
				'null' => TRUE,
			],
			'commercial_snapshot' => [
				'type' => 'JSON',
				'null' => FALSE,
			],
			'failure_reason' => [
				'type' => 'VARCHAR',
				'constraint' => 500,
				'null' => TRUE,
			],
			'paid_at' => [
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
		$this->dbforge->add_key(['user_id', 'status']);
		$this->dbforge->add_key('provider_order_id');
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('orders', TRUE);
		$this->db->query("ALTER TABLE `orders`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_orders_reference_id` (`reference_id`),
			ADD UNIQUE KEY `uq_orders_idempotency_key` (`idempotency_key`)");

		// 3. subscriptions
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
			'reference_id' => [
				'type' => 'VARCHAR',
				'constraint' => 64,
				'null' => FALSE,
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
			'product_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'payment_configuration_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'payment_account_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'cost_center_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'payment_customer_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'provider_subscription_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'status' => [
				'type' => 'ENUM("pending","active","paused","canceled","expired")',
				'default' => 'pending',
				'null' => FALSE,
			],
			'interval' => [
				'type' => 'ENUM("weekly","biweekly","monthly","bimonthly","quarterly","semiannual","yearly")',
				'null' => FALSE,
			],
			'payment_method' => [
				'type' => 'ENUM("pix","boleto","credit_card")',
				'null' => FALSE,
			],
			'amount_in_cents' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'currency' => [
				'type' => 'VARCHAR',
				'constraint' => 3,
				'default' => 'BRL',
				'null' => FALSE,
			],
			'max_cycles' => [
				'type' => 'SMALLINT',
				'constraint' => 5,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'next_due_date' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'end_date' => [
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
		$this->dbforge->add_key('provider_subscription_id');
		$this->dbforge->add_key(['user_id', 'status']);
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('subscriptions', TRUE);
		$this->db->query("ALTER TABLE `subscriptions`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_subs_reference_id` (`reference_id`)");

		// 4. subscription_cycles
		$this->dbforge->add_field([
			'id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'subscription_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'provider_cycle_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => FALSE,
			],
			'sequence' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'starts_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'ends_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
			'status' => [
				'type' => 'ENUM("pending","paid","partially_paid","overdue","failed","canceled","refunded")',
				'default' => 'pending',
				'null' => FALSE,
			],
			'amount_in_cents' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'currency' => [
				'type' => 'VARCHAR',
				'constraint' => 3,
				'default' => 'BRL',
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
		$this->dbforge->create_table('subscription_cycles', TRUE);
		$this->db->query("ALTER TABLE `subscription_cycles`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_sub_cycles_provider` (`subscription_id`, `provider_cycle_id`)");

		// 5. charges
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
				'null' => TRUE,
			],
			'subscription_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'subscription_cycle_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'payment_account_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'provider_charge_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => FALSE,
			],
			'provider_order_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'provider_subscription_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'provider_cycle_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'reference_id' => [
				'type' => 'VARCHAR',
				'constraint' => 64,
				'null' => TRUE,
			],
			'payment_method' => [
				'type' => 'ENUM("pix","boleto","credit_card")',
				'null' => FALSE,
			],
			'status' => [
				'type' => 'ENUM("pending","authorized","paid","overdue","failed","canceled","refunded","partially_refunded","chargeback")',
				'default' => 'pending',
				'null' => FALSE,
			],
			'amount_in_cents' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => FALSE,
			],
			'paid_amount_in_cents' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'refunded_amount_in_cents' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'currency' => [
				'type' => 'VARCHAR',
				'constraint' => 3,
				'default' => 'BRL',
				'null' => FALSE,
			],
			'installment_number' => [
				'type' => 'TINYINT',
				'constraint' => 3,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'due_date' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'paid_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'refunded_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'pix_copy_paste' => [
				'type' => 'TEXT',
				'null' => TRUE,
			],
			'pix_qr_code_base64' => [
				'type' => 'LONGTEXT',
				'null' => TRUE,
			],
			'pix_expires_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'boleto_digitable_line' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => TRUE,
			],
			'boleto_barcode' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => TRUE,
			],
			'boleto_pdf_url' => [
				'type' => 'VARCHAR',
				'constraint' => 500,
				'null' => TRUE,
			],
			'boleto_our_number' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => TRUE,
			],
			'card_brand' => [
				'type' => 'VARCHAR',
				'constraint' => 50,
				'null' => TRUE,
			],
			'card_last_four' => [
				'type' => 'VARCHAR',
				'constraint' => 4,
				'null' => TRUE,
			],
			'card_token' => [
				'type' => 'VARCHAR',
				'constraint' => 255,
				'null' => TRUE,
			],
			'payment_url' => [
				'type' => 'VARCHAR',
				'constraint' => 500,
				'null' => TRUE,
			],
			'receipt_url' => [
				'type' => 'VARCHAR',
				'constraint' => 500,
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
		$this->dbforge->add_key('order_id');
		$this->dbforge->add_key('subscription_id');
		$this->dbforge->add_key('status');
		$this->dbforge->create_table('charges', TRUE);
		$this->db->query("ALTER TABLE `charges`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			MODIFY `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_charges_account_provider` (`payment_account_id`, `provider_charge_id`)");

		// 6. payment_webhook_events
		$this->dbforge->add_field([
			'id' => [
				'type' => 'BIGINT',
				'constraint' => 20,
				'unsigned' => TRUE,
				'auto_increment' => TRUE,
			],
			'provider_slug' => [
				'type' => 'VARCHAR',
				'constraint' => 50,
				'null' => FALSE,
			],
			'payment_account_id' => [
				'type' => 'INT',
				'constraint' => 10,
				'unsigned' => TRUE,
				'null' => TRUE,
			],
			'event_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'event_type' => [
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => FALSE,
			],
			'provider_charge_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'provider_subscription_id' => [
				'type' => 'VARCHAR',
				'constraint' => 150,
				'null' => TRUE,
			],
			'payload' => [
				'type' => 'JSON',
				'null' => FALSE,
			],
			'processing_status' => [
				'type' => 'ENUM("received","processed","ignored","failed")',
				'default' => 'received',
				'null' => FALSE,
			],
			'error_message' => [
				'type' => 'TEXT',
				'null' => TRUE,
			],
			'processed_at' => [
				'type' => 'DATETIME',
				'null' => TRUE,
			],
			'created_at' => [
				'type' => 'DATETIME',
				'null' => FALSE,
			],
		]);
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('provider_charge_id');
		$this->dbforge->add_key('processing_status');
		$this->dbforge->create_table('payment_webhook_events', TRUE);
		$this->db->query("ALTER TABLE `payment_webhook_events`
			MODIFY `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			ADD UNIQUE KEY `uq_webhook_provider_event` (`provider_slug`, `event_id`)");
	}

	public function down()
	{
		$this->dbforge->drop_table('payment_webhook_events', TRUE);
		$this->dbforge->drop_table('charges', TRUE);
		$this->dbforge->drop_table('subscription_cycles', TRUE);
		$this->dbforge->drop_table('subscriptions', TRUE);
		$this->dbforge->drop_table('orders', TRUE);
		$this->dbforge->drop_table('payment_customers', TRUE);
	}
}
