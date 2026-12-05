<?php

namespace app\usecases\sales;

use app\domain\sales\repositories\CartRepositoryInterface;

/**
 * Use case for counting items inside the authenticated student's active shopping cart.
 */
class CountCartItemsUseCase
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
	 * Count items in the user's active cart.
	 *
	 * @param int $user_id Student user ID
	 * @return int
	 */
	public function execute(int $user_id): int
	{
		if ($user_id <= 0) {
			return 0;
		}

		$cart = $this->cart_repository->find_active_by_user($user_id);
		if ($cart === null) {
			return 0;
		}

		return $cart->count_items();
	}
}
