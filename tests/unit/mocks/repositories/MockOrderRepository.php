<?php

namespace tests\unit\mocks\repositories;

use app\domain\sales\Order;
use app\domain\sales\repositories\OrderRepositoryInterface;
use app\models\dtos\OrderDatabase;
use app\models\mappers\OrderMapper;

/**
 * Shared mock repository for Order tests.
 */
class MockOrderRepository implements OrderRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	/** @var array<int, array<\app\domain\sales\OrderItem>> */
	private array $items_by_order = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Order
	{
		if (!isset($this->rows[$id]) || !empty($this->rows[$id]['deleted_at'])) {
			return null;
		}

		return OrderMapper::to_entity(new OrderDatabase($this->rows[$id]), $this->items_by_order[$id] ?? []);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_idempotency_key(string $idempotency_key): ?Order
	{
		foreach ($this->rows as $order_id => $row) {
			if ($row['idempotency_key'] === $idempotency_key && empty($row['deleted_at'])) {
				return OrderMapper::to_entity(new OrderDatabase($row), $this->items_by_order[$order_id] ?? []);
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_order_id(string $provider_order_id): ?Order
	{
		foreach ($this->rows as $order_id => $row) {
			if ($row['provider_order_id'] === $provider_order_id && empty($row['deleted_at'])) {
				return OrderMapper::to_entity(new OrderDatabase($row), $this->items_by_order[$order_id] ?? []);
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_user(int $user_id): array
	{
		$matched = [];
		foreach ($this->rows as $order_id => $row) {
			if ((int) $row['user_id'] === $user_id && empty($row['deleted_at'])) {
				$matched[] = OrderMapper::to_entity(new OrderDatabase($row), $this->items_by_order[$order_id] ?? []);
			}
		}

		return array_reverse($matched);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_batch_reference(string $batch_reference): array
	{
		$matched = [];
		foreach ($this->rows as $order_id => $row) {
			if (($row['checkout_batch_reference'] ?? null) === $batch_reference && empty($row['deleted_at'])) {
				$matched[] = OrderMapper::to_entity(new OrderDatabase($row), $this->items_by_order[$order_id] ?? []);
			}
		}

		return $matched;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Order $order): Order
	{
		if ($order->get_id() === null) {
			$id = $this->auto_increment++;
			$data = OrderMapper::to_database_create($order);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$data['deleted_at'] = null;
			$this->rows[$id] = $data;
			if (!empty($order->get_items())) {
				$this->items_by_order[$id] = $order->get_items();
			}
			return $this->find_by_id($id);
		}

		$id = $order->get_id();
		$data = OrderMapper::to_database_update($order);
		$this->rows[$id] = array_merge($this->rows[$id], $data, ['updated_at' => date('Y-m-d H:i:s')]);
		if (!empty($order->get_items())) {
			$this->items_by_order[$id] = $order->get_items();
		}
		return $this->find_by_id($id);
	}
}
