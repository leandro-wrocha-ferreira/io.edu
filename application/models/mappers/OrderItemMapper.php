<?php

namespace app\models\mappers;

use app\domain\sales\OrderItem;
use app\models\dtos\OrderItemDto;

/**
 * Mapper for converting between OrderItemDto objects and OrderItem domain entities.
 */
class OrderItemMapper
{
	/**
	 * Convert an OrderItemDto into an OrderItem domain entity.
	 *
	 * @param OrderItemDto $row Raw database DTO
	 * @return OrderItem
	 */
	public static function to_entity(OrderItemDto $row): OrderItem
	{
		return OrderItem::create(
			$row->order_id,
			$row->course_id,
			$row->product_id,
			$row->amount_in_cents,
			$row->currency,
			$row->class_id,
			$row->product_price_version_id,
			$row->cost_center_id,
			$row->commercial_snapshot,
			$row->id,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Convert multiple raw database rows into OrderItem entities.
	 *
	 * @param array<int, array<string, mixed>> $rows Raw database rows
	 * @return array<OrderItem>
	 */
	public static function to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new OrderItemDto($row));
		}

		return $entities;
	}

	/**
	 * Map an OrderItem entity to database array for insert.
	 *
	 * @param int $order_id Parent order ID
	 * @param OrderItem $item OrderItem entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(int $order_id, OrderItem $item): array
	{
		return [
			'order_id' => $order_id,
			'course_id' => $item->get_course_id(),
			'class_id' => $item->get_class_id(),
			'product_id' => $item->get_product_id(),
			'product_price_version_id' => $item->get_product_price_version_id(),
			'cost_center_id' => $item->get_cost_center_id(),
			'amount_in_cents' => $item->get_amount_in_cents(),
			'currency' => $item->get_currency(),
			'commercial_snapshot' => json_encode($item->get_commercial_snapshot(), JSON_UNESCAPED_UNICODE),
		];
	}
}
