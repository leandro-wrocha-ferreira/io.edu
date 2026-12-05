<?php

namespace app\domain\sales;

use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing an item inside a student's shopping Cart.
 */
final class CartItem
{
	private ?int $id = null;
	private ?int $cart_id = null;
	private int $course_id;
	private int $product_id;
	private ?int $class_id = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;

	/**
	 * Create a CartItem domain entity.
	 *
	 * @param int $course_id Course ID
	 * @param int $product_id Product ID
	 * @param int|null $class_id Optional selected class ID
	 * @param int|null $cart_id Optional parent cart ID
	 * @param int|null $id Optional record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 * @throws ValidationException When required IDs are invalid
	 */
	public static function create(
		int $course_id,
		int $product_id,
		?int $class_id = null,
		?int $cart_id = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		if ($course_id <= 0 || $product_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$item = new self();
		$item->id = $id;
		$item->cart_id = $cart_id !== null && $cart_id > 0 ? $cart_id : null;
		$item->course_id = $course_id;
		$item->product_id = $product_id;
		$item->class_id = $class_id !== null && $class_id > 0 ? $class_id : null;
		$item->created_at = $created_at ?? new DateTime();
		$item->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);

		return $item;
	}

	/**
	 * Update the selected course class for this cart item.
	 *
	 * @param int|null $class_id Selected class ID or null
	 * @return void
	 */
	public function update_class(?int $class_id): void
	{
		$this->class_id = $class_id !== null && $class_id > 0 ? $class_id : null;
		$this->updated_at = new DateTime();
	}

	/**
	 * Synchronize the linked commercial product ID.
	 *
	 * @param int $product_id Product ID
	 * @return void
	 * @throws ValidationException When product ID is invalid
	 */
	public function update_product(int $product_id): void
	{
		if ($product_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$this->product_id = $product_id;
		$this->updated_at = new DateTime();
	}

	/**
	 * Attach this item to a persisted cart ID.
	 *
	 * @param int $cart_id Cart ID
	 * @return void
	 */
	public function attach_to_cart(int $cart_id): void
	{
		if ($cart_id > 0) {
			$this->cart_id = $cart_id;
		}
	}

	/**
	 * Get cart item ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get parent cart ID.
	 *
	 * @return int|null
	 */
	public function get_cart_id(): ?int
	{
		return $this->cart_id;
	}

	/**
	 * Get course ID.
	 *
	 * @return int
	 */
	public function get_course_id(): int
	{
		return $this->course_id;
	}

	/**
	 * Get product ID.
	 *
	 * @return int
	 */
	public function get_product_id(): int
	{
		return $this->product_id;
	}

	/**
	 * Get selected class ID.
	 *
	 * @return int|null
	 */
	public function get_class_id(): ?int
	{
		return $this->class_id;
	}

	/**
	 * Get creation timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	/**
	 * Get update timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}
}
