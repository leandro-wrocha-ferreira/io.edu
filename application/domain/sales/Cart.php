<?php

namespace app\domain\sales;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\sales\value_objects\CartStatus;
use DateTime;

/**
 * Aggregate root representing a student's shopping Cart.
 */
final class Cart
{
	private ?int $id = null;
	private int $user_id;
	private CartStatus $status;
	private ?DateTime $converted_at = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;

	/** @var array<int, CartItem> */
	private array $items = [];

	/**
	 * Create a Cart domain entity.
	 *
	 * @param int $user_id Student user ID
	 * @param CartStatus|null $status Cart lifecycle status
	 * @param DateTime|null $converted_at Conversion timestamp
	 * @param array<CartItem> $items Cart items belonging to this cart
	 * @param int|null $id Optional cart ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Soft deletion timestamp
	 * @return self
	 * @throws ValidationException When user ID is invalid
	 */
	public static function create(
		int $user_id,
		?CartStatus $status = null,
		?DateTime $converted_at = null,
		array $items = [],
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null
	): self
	{
		if ($user_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$cart = new self();
		$cart->id = $id;
		$cart->user_id = $user_id;
		$cart->status = $status ?? CartStatus::active();
		$cart->converted_at = $converted_at;
		$cart->created_at = $created_at ?? new DateTime();
		$cart->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$cart->deleted_at = $deleted_at;

		foreach ($items as $item) {
			if ($item instanceof CartItem) {
				$cart->items[$item->get_course_id()] = $item;
			}
		}

		return $cart;
	}

	/**
	 * Add a course item to the cart or update class selection if already present.
	 *
	 * @param int $course_id Course ID
	 * @param int $product_id Product ID
	 * @param int|null $class_id Optional class ID
	 * @return CartItem
	 */
	public function add_item(int $course_id, int $product_id, ?int $class_id = null): CartItem
	{
		if (isset($this->items[$course_id])) {
			$existing_item = $this->items[$course_id];
			$existing_item->update_product($product_id);
			if ($class_id !== null && $class_id > 0) {
				$existing_item->update_class($class_id);
			}
			$this->updated_at = new DateTime();
			return $existing_item;
		}

		$item = CartItem::create($course_id, $product_id, $class_id, $this->id);
		$this->items[$course_id] = $item;
		$this->updated_at = new DateTime();

		return $item;
	}

	/**
	 * Update the selected class for an existing item in the cart.
	 *
	 * @param int $course_id Course ID
	 * @param int|null $class_id Selected class ID
	 * @return CartItem
	 * @throws NotFoundException When the course is not in the cart
	 */
	public function update_item_class(int $course_id, ?int $class_id): CartItem
	{
		if (!isset($this->items[$course_id])) {
			throw new NotFoundException("Cart item not found");
		}

		$this->items[$course_id]->update_class($class_id);
		$this->updated_at = new DateTime();

		return $this->items[$course_id];
	}

	/**
	 * Remove a course item from the cart.
	 *
	 * @param int $course_id Course ID
	 * @return void
	 * @throws NotFoundException When the course is not in the cart
	 */
	public function remove_item(int $course_id): void
	{
		if (!isset($this->items[$course_id])) {
			throw new NotFoundException("Cart item not found");
		}

		unset($this->items[$course_id]);
		$this->updated_at = new DateTime();
	}

	/**
	 * Remove all items from the cart.
	 *
	 * @return void
	 */
	public function clear(): void
	{
		$this->items = [];
		$this->updated_at = new DateTime();
	}

	/**
	 * Mark the cart as converted into checkout orders.
	 *
	 * @param DateTime|null $converted_at Conversion timestamp
	 * @return void
	 */
	public function mark_converted(?DateTime $converted_at = null): void
	{
		$now = new DateTime();
		$this->status = CartStatus::converted();
		$this->converted_at = $this->converted_at ?? ($converted_at ?? $now);
		$this->updated_at = $now;
	}

	/**
	 * Mark the cart as abandoned.
	 *
	 * @return void
	 */
	public function mark_abandoned(): void
	{
		$this->status = CartStatus::abandoned();
		$this->updated_at = new DateTime();
	}

	/**
	 * Find a specific item by course ID.
	 *
	 * @param int $course_id Course ID
	 * @return CartItem|null
	 */
	public function find_item(int $course_id): ?CartItem
	{
		return $this->items[$course_id] ?? null;
	}

	/**
	 * Check whether the cart contains a specific course.
	 *
	 * @param int $course_id Course ID
	 * @return bool
	 */
	public function has_item(int $course_id): bool
	{
		return isset($this->items[$course_id]);
	}

	/**
	 * Check whether the cart has no items.
	 *
	 * @return bool
	 */
	public function is_empty(): bool
	{
		return empty($this->items);
	}

	/**
	 * Count total items in the cart.
	 *
	 * @return int
	 */
	public function count_items(): int
	{
		return count($this->items);
	}

	/**
	 * Get all cart items.
	 *
	 * @return array<int, CartItem>
	 */
	public function get_items(): array
	{
		return array_values($this->items);
	}

	/**
	 * Get cart ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get owner user ID.
	 *
	 * @return int
	 */
	public function get_user_id(): int
	{
		return $this->user_id;
	}

	/**
	 * Get cart status value object.
	 *
	 * @return CartStatus
	 */
	public function get_status(): CartStatus
	{
		return $this->status;
	}

	/**
	 * Get conversion timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_converted_at(): ?DateTime
	{
		return $this->converted_at;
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

	/**
	 * Get soft deletion timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}
}
