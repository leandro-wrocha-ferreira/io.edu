<?php

namespace app\models\mappers;

use app\domain\sales\Cart;
use app\domain\sales\CartItem;
use app\domain\sales\value_objects\CartStatus;
use app\models\dtos\CartDto;
use app\models\dtos\CartItemDto;

/**
 * Mapper for converting between Cart/CartItem DTOs and domain entities.
 */
class CartMapper
{
	/**
	 * Convert a CartDto and its CartItemDto rows into a Cart domain entity.
	 *
	 * @param CartDto $row Raw cart DTO
	 * @param array<CartItemDto> $item_dtos Raw cart item DTOs
	 * @return Cart
	 */
	public static function to_entity(CartDto $row, array $item_dtos = []): Cart
	{
		$items = [];
		foreach ($item_dtos as $item_dto) {
			$items[] = self::item_to_entity($item_dto);
		}

		return Cart::create(
			$row->user_id,
			new CartStatus($row->status),
			$row->converted_at,
			$items,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at
		);
	}

	/**
	 * Convert a CartItemDto into a CartItem domain entity.
	 *
	 * @param CartItemDto $row Raw cart item DTO
	 * @return CartItem
	 */
	public static function item_to_entity(CartItemDto $row): CartItem
	{
		return CartItem::create(
			$row->course_id,
			$row->product_id,
			$row->class_id,
			$row->cart_id,
			$row->id,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Map a Cart entity to database array for insert.
	 *
	 * @param Cart $cart Cart entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(Cart $cart): array
	{
		return [
			'user_id' => $cart->get_user_id(),
			'status' => (string) $cart->get_status(),
			'converted_at' => $cart->get_converted_at()?->format('Y-m-d H:i:s'),
		];
	}

	/**
	 * Map a Cart entity to database array for update.
	 *
	 * @param Cart $cart Cart entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(Cart $cart): array
	{
		$data = self::to_database_create($cart);
		$data['deleted_at'] = $cart->get_deleted_at()?->format('Y-m-d H:i:s');

		return $data;
	}

	/**
	 * Map a CartItem entity to database array for insert.
	 *
	 * @param int $cart_id Parent cart ID
	 * @param CartItem $item CartItem entity
	 * @return array<string, mixed>
	 */
	public static function item_to_database_create(int $cart_id, CartItem $item): array
	{
		return [
			'cart_id' => $cart_id,
			'course_id' => $item->get_course_id(),
			'product_id' => $item->get_product_id(),
			'class_id' => $item->get_class_id(),
		];
	}

	/**
	 * Map a CartItem entity to database array for update.
	 *
	 * @param CartItem $item CartItem entity
	 * @return array<string, mixed>
	 */
	public static function item_to_database_update(CartItem $item): array
	{
		return [
			'product_id' => $item->get_product_id(),
			'class_id' => $item->get_class_id(),
		];
	}
}
