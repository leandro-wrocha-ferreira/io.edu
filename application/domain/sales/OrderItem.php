<?php

namespace app\domain\sales;

use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing a frozen commercial item belonging to an Order.
 */
final class OrderItem
{
	private ?int $id = null;
	private int $order_id;
	private int $course_id;
	private ?int $class_id = null;
	private int $product_id;
	private ?int $product_price_version_id = null;
	private ?int $cost_center_id = null;
	private int $amount_in_cents = 0;
	private string $currency = 'BRL';
	private array $commercial_snapshot = [];
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;

	/**
	 * Create an OrderItem domain entity.
	 *
	 * @param int $order_id Order ID (0 allowed before batch persistence)
	 * @param int $course_id Course ID
	 * @param int $product_id Product ID
	 * @param int $amount_in_cents Frozen unit price in cents
	 * @param string $currency Currency ISO code
	 * @param int|null $class_id Selected class ID
	 * @param int|null $product_price_version_id Frozen price version ID
	 * @param int|null $cost_center_id Cost center ID
	 * @param array<string, mixed> $commercial_snapshot Frozen commercial snapshot
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 * @throws ValidationException When invariants are violated
	 */
	public static function create(
		int $order_id,
		int $course_id,
		int $product_id,
		int $amount_in_cents,
		string $currency = 'BRL',
		?int $class_id = null,
		?int $product_price_version_id = null,
		?int $cost_center_id = null,
		array $commercial_snapshot = [],
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		if ($order_id < 0 || $course_id <= 0 || $product_id <= 0 || $amount_in_cents < 0) {
			throw new ValidationException("Validation failed");
		}

		$item = new self();
		$item->id = $id;
		$item->order_id = $order_id;
		$item->course_id = $course_id;
		$item->class_id = $class_id !== null && $class_id > 0 ? $class_id : null;
		$item->product_id = $product_id;
		$item->product_price_version_id = $product_price_version_id !== null && $product_price_version_id > 0 ? $product_price_version_id : null;
		$item->cost_center_id = $cost_center_id !== null && $cost_center_id > 0 ? $cost_center_id : null;
		$item->amount_in_cents = $amount_in_cents;
		$item->currency = strtoupper(trim($currency)) ?: 'BRL';
		$item->commercial_snapshot = $commercial_snapshot;
		$item->created_at = $created_at ?? new DateTime();
		$item->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);

		return $item;
	}

	/**
	 * Bind this item to a persisted order ID.
	 *
	 * @param int $order_id Order ID
	 * @return void
	 * @throws ValidationException When order ID is invalid
	 */
	public function attach_to_order(int $order_id): void
	{
		if ($order_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$this->order_id = $order_id;
	}

	/**
	 * Get order item ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get parent order ID.
	 *
	 * @return int
	 */
	public function get_order_id(): int
	{
		return $this->order_id;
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
	 * Get selected class ID.
	 *
	 * @return int|null
	 */
	public function get_class_id(): ?int
	{
		return $this->class_id;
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
	 * Get price version ID snapshot.
	 *
	 * @return int|null
	 */
	public function get_product_price_version_id(): ?int
	{
		return $this->product_price_version_id;
	}

	/**
	 * Get cost center ID.
	 *
	 * @return int|null
	 */
	public function get_cost_center_id(): ?int
	{
		return $this->cost_center_id;
	}

	/**
	 * Get amount in cents.
	 *
	 * @return int
	 */
	public function get_amount_in_cents(): int
	{
		return $this->amount_in_cents;
	}

	/**
	 * Get currency ISO code.
	 *
	 * @return string
	 */
	public function get_currency(): string
	{
		return $this->currency;
	}

	/**
	 * Get commercial snapshot array.
	 *
	 * @return array<string, mixed>
	 */
	public function get_commercial_snapshot(): array
	{
		return $this->commercial_snapshot;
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
