<?php

namespace app\domain\sales\repositories;

use app\domain\sales\OrderItem;

/**
 * Repository interface for OrderItem persistence.
 */
interface OrderItemRepositoryInterface
{
	/**
	 * Persist a batch of OrderItem entities for a given order ID.
	 *
	 * @param int $order_id Order ID
	 * @param array<OrderItem> $items OrderItem entities
	 * @return array<OrderItem>
	 */
	public function save_batch(int $order_id, array $items): array;

	/**
	 * Find all items belonging to a specific order.
	 *
	 * @param int $order_id Order ID
	 * @return array<OrderItem>
	 */
	public function find_by_order_id(int $order_id): array;
}
