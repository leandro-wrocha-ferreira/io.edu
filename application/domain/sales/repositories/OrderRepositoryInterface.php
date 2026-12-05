<?php

namespace app\domain\sales\repositories;

use app\domain\sales\Order;

/**
 * Repository interface for Order persistence.
 */
interface OrderRepositoryInterface
{
	/**
	 * Find an order by ID.
	 *
	 * @param int $id Order ID
	 * @return Order|null
	 */
	public function find_by_id(int $id): ?Order;

	/**
	 * Find an order by idempotency key.
	 *
	 * @param string $idempotency_key Idempotency key
	 * @return Order|null
	 */
	public function find_by_idempotency_key(string $idempotency_key): ?Order;

	/**
	 * Find an order by external provider order ID.
	 *
	 * @param string $provider_order_id External order ID
	 * @return Order|null
	 */
	public function find_by_provider_order_id(string $provider_order_id): ?Order;

	/**
	 * Find all orders belonging to a user ordered by newest first.
	 *
	 * @param int $user_id User ID
	 * @return array<Order>
	 */
	public function find_all_by_user(int $user_id): array;

	/**
	 * Find all orders belonging to a consolidated checkout batch reference.
	 *
	 * @param string $batch_reference Checkout batch reference
	 * @return array<Order>
	 */
	public function find_by_batch_reference(string $batch_reference): array;

	/**
	 * Save (insert or update) an order.
	 *
	 * @param Order $order Order entity
	 * @return Order
	 */
	public function save(Order $order): Order;
}
