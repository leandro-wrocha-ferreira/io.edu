<?php

namespace app\usecases\sales;

use app\domain\exceptions\NotFoundException;
use app\domain\sales\Cart;
use app\domain\sales\repositories\CartRepositoryInterface;

/**
 * Use case for removing a course item from the student's active shopping cart.
 */
class RemoveFromCartUseCase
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
	 * Remove a course from the student's active cart.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID to remove
	 * @return Cart
	 * @throws NotFoundException When the item is not in the active cart
	 */
	public function execute(int $user_id, int $course_id): Cart
	{
		$cart = $this->cart_repository->find_active_by_user($user_id);
		if ($cart === null || !$cart->has_item($course_id)) {
			throw new NotFoundException("Cart item not found");
		}

		$cart->remove_item($course_id);
		if ($cart->get_id() !== null) {
			$this->cart_repository->delete_item((int) $cart->get_id(), $course_id);
		}

		return $this->cart_repository->save($cart);
	}
}
