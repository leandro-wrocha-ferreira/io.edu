<?php

namespace app\domain\sales\repositories;

use app\domain\sales\Cart;

/**
 * Repository interface for Cart persistence.
 */
interface CartRepositoryInterface
{
	/**
	 * Find the active shopping cart for a user (including its items).
	 *
	 * @param int $user_id Student user ID
	 * @return Cart|null
	 */
	public function find_active_by_user(int $user_id): ?Cart;

	/**
	 * Find a cart by ID (including its items).
	 *
	 * @param int $cart_id Cart ID
	 * @return Cart|null
	 */
	public function find_by_id(int $cart_id): ?Cart;

	/**
	 * Save (insert or update) a cart and synchronize its items.
	 *
	 * @param Cart $cart Cart aggregate
	 * @return Cart
	 */
	public function save(Cart $cart): Cart;

	/**
	 * Delete a single course item from a cart.
	 *
	 * @param int $cart_id Cart ID
	 * @param int $course_id Course ID
	 * @return void
	 */
	public function delete_item(int $cart_id, int $course_id): void;

	/**
	 * Delete all items belonging to a cart.
	 *
	 * @param int $cart_id Cart ID
	 * @return void
	 */
	public function clear_items(int $cart_id): void;
}
