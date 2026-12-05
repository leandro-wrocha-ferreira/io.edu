<?php

namespace app\domain\sales;

use app\domain\exceptions\ValidationException;
use app\domain\sales\value_objects\OrderStatus;
use DateTime;

/**
 * Domain entity representing a student course purchase Order.
 */
final class Order
{
	private ?int $id = null;
	private string $reference_id;
	private string $idempotency_key;
	private int $user_id;
	private ?int $cart_id = null;
	private ?string $checkout_batch_reference = null;
	private ?int $course_id = null;
	private ?int $class_id = null;
	private ?int $product_id = null;
	private ?int $product_price_version_id = null;
	private ?int $payment_configuration_id = null;
	private ?int $payment_account_id = null;
	private ?int $cost_center_id = null;
	private ?int $payment_customer_id = null;
	private string $billing_model;
	private string $payment_method;
	private int $installments = 1;
	private int $amount_in_cents = 0;
	private string $currency = 'BRL';
	private OrderStatus $status;
	private ?string $provider_order_id = null;
	private ?string $provider_slug = null;
	private array $commercial_snapshot = [];
	private ?string $failure_reason = null;
	private ?DateTime $paid_at = null;
	private ?DateTime $canceled_at = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;

	/** @var array<OrderItem> */
	private array $items = [];

	/**
	 * Create an Order domain entity.
	 *
	 * @param string $reference_id Unique order reference ID
	 * @param string $idempotency_key Unique idempotency key
	 * @param int $user_id Student user ID
	 * @param int|null $course_id Course ID (null for multi-item cart orders)
	 * @param int|null $product_id Product ID (null for multi-item cart orders)
	 * @param string $billing_model Billing model ('one_time'|'subscription'|'free')
	 * @param string $payment_method Payment method ('pix'|'boleto'|'credit_card'|'free')
	 * @param int $amount_in_cents Order amount in cents
	 * @param string $currency Currency ISO code
	 * @param OrderStatus|null $status Order status
	 * @param int $installments Installments count
	 * @param int|null $class_id Optional class ID
	 * @param int|null $product_price_version_id Price version ID snapshot
	 * @param int|null $payment_configuration_id Payment configuration ID
	 * @param int|null $payment_account_id Payment account ID
	 * @param int|null $cost_center_id Cost center ID
	 * @param int|null $payment_customer_id Payment customer ID
	 * @param string|null $provider_order_id Gateway order ID
	 * @param string|null $provider_slug Gateway slug
	 * @param array<string, mixed> $commercial_snapshot Frozen commercial snapshot
	 * @param string|null $failure_reason Failure reason if failed
	 * @param DateTime|null $paid_at Payment timestamp
	 * @param DateTime|null $canceled_at Cancellation timestamp
	 * @param int|null $id Order ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Deletion timestamp
	 * @param int|null $cart_id Optional originating cart ID
	 * @param string|null $checkout_batch_reference Optional multi-order batch reference
	 * @param array<OrderItem> $items Order items attached to this order
	 * @return self
	 * @throws ValidationException When invariants are violated
	 */
	public static function create(
		string $reference_id,
		string $idempotency_key,
		int $user_id,
		?int $course_id,
		?int $product_id,
		string $billing_model,
		string $payment_method,
		int $amount_in_cents,
		string $currency = 'BRL',
		?OrderStatus $status = null,
		int $installments = 1,
		?int $class_id = null,
		?int $product_price_version_id = null,
		?int $payment_configuration_id = null,
		?int $payment_account_id = null,
		?int $cost_center_id = null,
		?int $payment_customer_id = null,
		?string $provider_order_id = null,
		?string $provider_slug = null,
		array $commercial_snapshot = [],
		?string $failure_reason = null,
		?DateTime $paid_at = null,
		?DateTime $canceled_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null,
		?int $cart_id = null,
		?string $checkout_batch_reference = null,
		array $items = []
	): self
	{
		if (trim($reference_id) === '' || trim($idempotency_key) === '' || $user_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		if (($course_id !== null && $course_id <= 0) || ($product_id !== null && $product_id <= 0)) {
			throw new ValidationException("Validation failed");
		}

		if ($amount_in_cents < 0 || $installments < 1) {
			throw new ValidationException("Validation failed");
		}

		$order = new self();
		$order->id = $id;
		$order->reference_id = trim($reference_id);
		$order->idempotency_key = trim($idempotency_key);
		$order->user_id = $user_id;
		$order->cart_id = $cart_id !== null && $cart_id > 0 ? $cart_id : null;
		$order->checkout_batch_reference = $checkout_batch_reference !== null && trim($checkout_batch_reference) !== '' ? trim($checkout_batch_reference) : null;
		$order->course_id = $course_id;
		$order->class_id = $class_id !== null && $class_id > 0 ? $class_id : null;
		$order->product_id = $product_id;
		$order->product_price_version_id = $product_price_version_id;
		$order->payment_configuration_id = $payment_configuration_id;
		$order->payment_account_id = $payment_account_id;
		$order->cost_center_id = $cost_center_id;
		$order->payment_customer_id = $payment_customer_id;
		$order->billing_model = $billing_model;
		$order->payment_method = $payment_method;
		$order->installments = $installments;
		$order->amount_in_cents = $amount_in_cents;
		$order->currency = strtoupper(trim($currency)) ?: 'BRL';
		$order->status = $status ?? OrderStatus::pending();
		$order->provider_order_id = $provider_order_id;
		$order->provider_slug = $provider_slug;
		$order->commercial_snapshot = $commercial_snapshot;
		$order->failure_reason = $failure_reason;
		$order->paid_at = $paid_at;
		$order->canceled_at = $canceled_at;
		$order->created_at = $created_at ?? new DateTime();
		$order->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$order->deleted_at = $deleted_at;
		$order->attach_items($items);

		return $order;
	}

	/**
	 * Attach gateway order ID and slug after provider creation.
	 *
	 * @param string $provider_order_id External order ID
	 * @param string $provider_slug Provider slug
	 * @return void
	 */
	public function attach_provider_order(string $provider_order_id, string $provider_slug): void
	{
		$this->provider_order_id = trim($provider_order_id);
		$this->provider_slug = trim($provider_slug);
		$this->updated_at = new DateTime();
	}

	/**
	 * Mark order as fully paid.
	 *
	 * @param DateTime|null $paid_at Payment timestamp
	 * @return void
	 */
	public function mark_paid(?DateTime $paid_at = null): void
	{
		$this->status = OrderStatus::paid();
		$this->paid_at = $this->paid_at ?? ($paid_at ?? new DateTime());
		$this->failure_reason = null;
		$this->updated_at = new DateTime();
	}

	/**
	 * Mark order as partially paid (e.g., 1st installment paid on credit card).
	 *
	 * @param DateTime|null $paid_at First payment timestamp
	 * @return void
	 */
	public function mark_partially_paid(?DateTime $paid_at = null): void
	{
		$this->status = OrderStatus::partially_paid();
		$this->paid_at = $this->paid_at ?? ($paid_at ?? new DateTime());
		$this->updated_at = new DateTime();
	}

	/**
	 * Mark order as failed with a reason.
	 *
	 * @param string $reason Failure description
	 * @return void
	 */
	public function mark_failed(string $reason): void
	{
		$this->status = OrderStatus::failed();
		$this->failure_reason = mb_substr(trim($reason), 0, 500);
		$this->updated_at = new DateTime();
	}

	/**
	 * Mark order as refunded or partially refunded.
	 *
	 * @param bool $partial Whether refund is partial
	 * @return void
	 */
	public function mark_refunded(bool $partial = false): void
	{
		$this->status = $partial ? OrderStatus::partially_refunded() : OrderStatus::refunded();
		$this->updated_at = new DateTime();
	}

	/**
	 * Mark order as canceled.
	 *
	 * @return void
	 */
	public function mark_canceled(): void
	{
		$now = new DateTime();
		$this->status = OrderStatus::canceled();
		$this->canceled_at = $this->canceled_at ?? $now;
		$this->updated_at = $now;
	}

	/**
	 * Attach order items to this order entity.
	 *
	 * @param array<OrderItem> $items OrderItem entities
	 * @return void
	 */
	public function attach_items(array $items): void
	{
		$filtered = [];
		foreach ($items as $item) {
			if ($item instanceof OrderItem) {
				$filtered[] = $item;
			}
		}
		$this->items = $filtered;
	}

	/**
	 * Get attached order items.
	 *
	 * @return array<OrderItem>
	 */
	public function get_items(): array
	{
		return $this->items;
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_reference_id(): string
	{
		return $this->reference_id;
	}

	public function get_idempotency_key(): string
	{
		return $this->idempotency_key;
	}

	public function get_user_id(): int
	{
		return $this->user_id;
	}

	/**
	 * Get originating cart ID.
	 *
	 * @return int|null
	 */
	public function get_cart_id(): ?int
	{
		return $this->cart_id;
	}

	/**
	 * Get consolidated checkout batch reference.
	 *
	 * @return string|null
	 */
	public function get_checkout_batch_reference(): ?string
	{
		return $this->checkout_batch_reference;
	}

	public function get_course_id(): ?int
	{
		return $this->course_id;
	}

	public function get_class_id(): ?int
	{
		return $this->class_id;
	}

	public function get_product_id(): ?int
	{
		return $this->product_id;
	}

	public function get_product_price_version_id(): ?int
	{
		return $this->product_price_version_id;
	}

	public function get_payment_configuration_id(): ?int
	{
		return $this->payment_configuration_id;
	}

	public function get_payment_account_id(): ?int
	{
		return $this->payment_account_id;
	}

	public function get_cost_center_id(): ?int
	{
		return $this->cost_center_id;
	}

	public function get_payment_customer_id(): ?int
	{
		return $this->payment_customer_id;
	}

	public function get_billing_model(): string
	{
		return $this->billing_model;
	}

	public function get_payment_method(): string
	{
		return $this->payment_method;
	}

	public function get_installments(): int
	{
		return $this->installments;
	}

	public function get_amount_in_cents(): int
	{
		return $this->amount_in_cents;
	}

	public function get_currency(): string
	{
		return $this->currency;
	}

	public function get_status(): OrderStatus
	{
		return $this->status;
	}

	public function get_provider_order_id(): ?string
	{
		return $this->provider_order_id;
	}

	public function get_provider_slug(): ?string
	{
		return $this->provider_slug;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_commercial_snapshot(): array
	{
		return $this->commercial_snapshot;
	}

	public function get_failure_reason(): ?string
	{
		return $this->failure_reason;
	}

	public function get_paid_at(): ?DateTime
	{
		return $this->paid_at;
	}

	public function get_canceled_at(): ?DateTime
	{
		return $this->canceled_at;
	}

	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}

	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}
}
