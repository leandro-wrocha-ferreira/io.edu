<?php

namespace tests\unit\mocks\repositories;

use app\domain\sales\Cart;
use app\domain\sales\repositories\CartRepositoryInterface;
use app\domain\sales\value_objects\CartStatus;
use app\models\dtos\CartDto;
use app\models\dtos\CartItemDto;
use app\models\mappers\CartMapper;

/**
 * Shared mock repository for Cart tests.
 */
class MockCartRepository implements CartRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $carts = [];

	/** @var array<int, array<int, array<string, mixed>>> */
	private array $cart_items = [];

	private int $cart_auto_increment = 1;
	private int $item_auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_active_by_user(int $user_id): ?Cart
	{
		foreach (array_reverse($this->carts, true) as $cart_id => $row) {
			if (
				(int) $row['user_id'] === $user_id
				&& $row['status'] === CartStatus::ACTIVE
				&& empty($row['deleted_at'])
			) {
				return $this->hydrate_cart((int) $cart_id);
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $cart_id): ?Cart
	{
		if (!isset($this->carts[$cart_id]) || !empty($this->carts[$cart_id]['deleted_at'])) {
			return null;
		}

		return $this->hydrate_cart($cart_id);
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Cart $cart): Cart
	{
		if ($cart->get_id() === null) {
			$cart_id = $this->cart_auto_increment++;
			$data = CartMapper::to_database_create($cart);
			$data['id'] = $cart_id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$data['deleted_at'] = null;
			$this->carts[$cart_id] = $data;
			$this->cart_items[$cart_id] = [];
		} else {
			$cart_id = (int) $cart->get_id();
			$data = CartMapper::to_database_update($cart);
			$this->carts[$cart_id] = array_merge(
				$this->carts[$cart_id] ?? ['id' => $cart_id, 'created_at' => date('Y-m-d H:i:s')],
				$data,
				['updated_at' => date('Y-m-d H:i:s')]
			);
		}

		$this->sync_items($cart_id, $cart->get_items());

		return $this->find_by_id($cart_id);
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_item(int $cart_id, int $course_id): void
	{
		if (!isset($this->cart_items[$cart_id])) {
			return;
		}

		unset($this->cart_items[$cart_id][$course_id]);
	}

	/**
	 * {@inheritDoc}
	 */
	public function clear_items(int $cart_id): void
	{
		$this->cart_items[$cart_id] = [];
	}

	/**
	 * Hydrate Cart entity with its stored items.
	 *
	 * @param int $cart_id Cart ID
	 * @return Cart
	 */
	private function hydrate_cart(int $cart_id): Cart
	{
		$item_dtos = [];
		foreach ($this->cart_items[$cart_id] ?? [] as $item_row) {
			$item_dtos[] = new CartItemDto($item_row);
		}

		return CartMapper::to_entity(new CartDto($this->carts[$cart_id]), $item_dtos);
	}

	/**
	 * Synchronize in-memory items for a cart.
	 *
	 * @param int $cart_id Cart ID
	 * @param array<\app\domain\sales\CartItem> $items CartItem entities
	 * @return void
	 */
	private function sync_items(int $cart_id, array $items): void
	{
		$existing = $this->cart_items[$cart_id] ?? [];
		$next = [];

		foreach ($items as $item) {
			$course_id = $item->get_course_id();
			if (isset($existing[$course_id])) {
				$row = $existing[$course_id];
				$row['product_id'] = $item->get_product_id();
				$row['class_id'] = $item->get_class_id();
				$row['updated_at'] = date('Y-m-d H:i:s');
				$next[$course_id] = $row;
			} else {
				$next[$course_id] = [
					'id' => $this->item_auto_increment++,
					'cart_id' => $cart_id,
					'course_id' => $course_id,
					'product_id' => $item->get_product_id(),
					'class_id' => $item->get_class_id(),
					'created_at' => date('Y-m-d H:i:s'),
					'updated_at' => date('Y-m-d H:i:s'),
				];
			}
		}

		$this->cart_items[$cart_id] = $next;
	}
}
