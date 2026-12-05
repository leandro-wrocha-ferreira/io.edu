<?php

namespace tests\unit\mocks\repositories;

use app\domain\sales\OrderItem;
use app\domain\sales\repositories\OrderItemRepositoryInterface;
use app\models\dtos\OrderItemDto;
use app\models\mappers\OrderItemMapper;

/**
 * Shared mock repository for OrderItem tests.
 */
class MockOrderItemRepository implements OrderItemRepositoryInterface
{
	/** @var array<int, array<int, array<string, mixed>>> */
	private array $rows_by_order = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function save_batch(int $order_id, array $items): array
	{
		if (!isset($this->rows_by_order[$order_id])) {
			$this->rows_by_order[$order_id] = [];
		}

		foreach ($items as $item) {
			if (!$item instanceof OrderItem) {
				continue;
			}

			$id = $this->auto_increment++;
			$data = OrderItemMapper::to_database_create($order_id, $item);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$this->rows_by_order[$order_id][] = $data;
		}

		return $this->find_by_order_id($order_id);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_order_id(int $order_id): array
	{
		$rows = $this->rows_by_order[$order_id] ?? [];
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = OrderItemMapper::to_entity(new OrderItemDto($row));
		}

		return $entities;
	}
}
