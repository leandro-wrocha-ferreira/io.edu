<?php

namespace app\models\mappers;

use app\domain\sales\Order;
use app\domain\sales\value_objects\OrderStatus;
use app\models\dtos\OrderDatabase;

/**
 * Mapper for converting between OrderDatabase DTOs and Order entities.
 */
class OrderMapper
{
	/**
	 * Convert a database DTO into an Order domain entity.
	 *
	 * @param OrderDatabase $row Raw database DTO
	 * @param array<\app\domain\sales\OrderItem> $items Optional hydrated order items
	 * @return Order
	 */
	public static function to_entity(OrderDatabase $row, array $items = []): Order
	{
		return Order::create(
			$row->reference_id,
			$row->idempotency_key,
			$row->user_id,
			$row->course_id,
			$row->product_id,
			$row->billing_model,
			$row->payment_method,
			$row->amount_in_cents,
			$row->currency,
			new OrderStatus($row->status),
			$row->installments,
			$row->class_id,
			$row->product_price_version_id,
			$row->payment_configuration_id,
			$row->payment_account_id,
			$row->cost_center_id,
			$row->payment_customer_id,
			$row->provider_order_id,
			$row->provider_slug,
			$row->commercial_snapshot,
			$row->failure_reason,
			$row->paid_at,
			$row->canceled_at,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at,
			$row->cart_id,
			$row->checkout_batch_reference,
			$items
		);
	}

	/**
	 * Convert multiple database rows into Order entities.
	 *
	 * @param array<array<string, mixed>> $rows Raw database rows
	 * @return array<Order>
	 */
	public static function to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new OrderDatabase($row));
		}

		return $entities;
	}

	/**
	 * Map an Order entity to database array for insert.
	 *
	 * @param Order $order Order entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(Order $order): array
	{
		return [
			'reference_id' => $order->get_reference_id(),
			'checkout_batch_reference' => $order->get_checkout_batch_reference(),
			'idempotency_key' => $order->get_idempotency_key(),
			'user_id' => $order->get_user_id(),
			'cart_id' => $order->get_cart_id(),
			'course_id' => $order->get_course_id(),
			'class_id' => $order->get_class_id(),
			'product_id' => $order->get_product_id(),
			'product_price_version_id' => $order->get_product_price_version_id(),
			'payment_configuration_id' => $order->get_payment_configuration_id(),
			'payment_account_id' => $order->get_payment_account_id(),
			'cost_center_id' => $order->get_cost_center_id(),
			'payment_customer_id' => $order->get_payment_customer_id(),
			'billing_model' => $order->get_billing_model(),
			'payment_method' => $order->get_payment_method(),
			'installments' => $order->get_installments(),
			'amount_in_cents' => $order->get_amount_in_cents(),
			'currency' => $order->get_currency(),
			'status' => (string) $order->get_status(),
			'provider_order_id' => $order->get_provider_order_id(),
			'provider_slug' => $order->get_provider_slug(),
			'commercial_snapshot' => json_encode($order->get_commercial_snapshot(), JSON_UNESCAPED_UNICODE),
			'failure_reason' => $order->get_failure_reason(),
			'paid_at' => $order->get_paid_at()?->format('Y-m-d H:i:s'),
			'canceled_at' => $order->get_canceled_at()?->format('Y-m-d H:i:s'),
		];
	}

	/**
	 * Map an Order entity to database array for update.
	 *
	 * @param Order $order Order entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(Order $order): array
	{
		$data = self::to_database_create($order);
		$data['deleted_at'] = $order->get_deleted_at()?->format('Y-m-d H:i:s');

		return $data;
	}
}
