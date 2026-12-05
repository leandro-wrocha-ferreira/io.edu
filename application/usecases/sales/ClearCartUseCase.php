<?php

namespace app\usecases\sales;

use app\domain\exceptions\NotFoundException;
use app\domain\sales\Cart;
use app\domain\sales\repositories\CartRepositoryInterface;

/**
 * Use case for clearing all items from the student's active shopping cart.
 */
class ClearCartUseCase
{
	private CartRepositoryInterface $cart_repository;

	/**
	 * Constructor.
	 *
	 * @param CartRepositoryInterface $cart_repository
	 */
	public function __construct(CartRepositoryInterface $cart_repository)
	{
		$this->cart_repository = $cart_repository;
	}

	/**
	 * Clear all items in the student's active cart.
	 *
	 * @param int $user_id Student user ID
	 * @return Cart|null
	 * @throws NotFoundException When user ID is invalid
	 */
	public function execute(int $user_id): ?Cart
	{
		if ($user_id <= 0) {
			throw new NotFoundException("User not found");
		}

		$cart = $this->cart_repository->find_active_by_user($user_id);
		if ($cart === null) {
			return null;
		}

		$cart->clear();
		if ($cart->get_id() !== null) {
			$this->cart_repository->clear_items((int) $cart->get_id());
		}

		return $this->cart_repository->save($cart);
	}
}
