<?php

namespace app\domain\sales;

use app\domain\exceptions\ValidationException;
use app\domain\sales\value_objects\SubscriptionStatus;
use DateTime;

/**
 * Domain entity representing a recurring Subscription.
 */
final class Subscription
{
	private ?int $id = null;
	private int $order_id;
	private string $reference_id;
	private int $user_id;
	private int $course_id;
	private ?int $class_id = null;
	private int $product_id;
	private int $payment_configuration_id;
	private int $payment_account_id;
	private ?int $cost_center_id = null;
	private int $payment_customer_id;
	private ?string $provider_subscription_id = null;
	private SubscriptionStatus $status;
	private string $interval;
	private string $payment_method;
	private int $amount_in_cents;
	private string $currency = 'BRL';
	private ?int $max_cycles = null;
	private ?DateTime $next_due_date = null;
	private ?DateTime $end_date = null;
	private ?DateTime $canceled_at = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;

	/**
	 * Create a Subscription domain entity.
	 *
	 * @param int $order_id Originating order ID
	 * @param string $reference_id Unique reference ID
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param int $product_id Product ID
	 * @param int $payment_configuration_id Payment configuration ID
	 * @param int $payment_account_id Payment account ID
	 * @param int $payment_customer_id Payment customer ID
	 * @param string $interval Billing interval
	 * @param string $payment_method Payment method
	 * @param int $amount_in_cents Amount in cents
	 * @param string $currency Currency ISO code
	 * @param SubscriptionStatus|null $status Subscription status
	 * @param int|null $class_id Optional class ID
	 * @param int|null $cost_center_id Optional cost center ID
	 * @param string|null $provider_subscription_id External subscription ID
	 * @param int|null $max_cycles Max billing cycles
	 * @param DateTime|null $next_due_date Next due date
	 * @param DateTime|null $end_date Subscription end date
	 * @param DateTime|null $canceled_at Cancellation timestamp
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Deletion timestamp
	 * @return self
	 * @throws ValidationException When required values are invalid
	 */
	public static function create(
		int $order_id,
		string $reference_id,
		int $user_id,
		int $course_id,
		int $product_id,
		int $payment_configuration_id,
		int $payment_account_id,
		int $payment_customer_id,
		string $interval,
		string $payment_method,
		int $amount_in_cents,
		string $currency = 'BRL',
		?SubscriptionStatus $status = null,
		?int $class_id = null,
		?int $cost_center_id = null,
		?string $provider_subscription_id = null,
		?int $max_cycles = null,
		?DateTime $next_due_date = null,
		?DateTime $end_date = null,
		?DateTime $canceled_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null
	): self
	{
		if ($order_id <= 0 || trim($reference_id) === '' || $amount_in_cents <= 0) {
			throw new ValidationException("Validation failed");
		}

		$subscription = new self();
		$subscription->id = $id;
		$subscription->order_id = $order_id;
		$subscription->reference_id = trim($reference_id);
		$subscription->user_id = $user_id;
		$subscription->course_id = $course_id;
		$subscription->class_id = $class_id !== null && $class_id > 0 ? $class_id : null;
		$subscription->product_id = $product_id;
		$subscription->payment_configuration_id = $payment_configuration_id;
		$subscription->payment_account_id = $payment_account_id;
		$subscription->cost_center_id = $cost_center_id;
		$subscription->payment_customer_id = $payment_customer_id;
		$subscription->provider_subscription_id = $provider_subscription_id;
		$subscription->status = $status ?? SubscriptionStatus::pending();
		$subscription->interval = $interval;
		$subscription->payment_method = $payment_method;
		$subscription->amount_in_cents = $amount_in_cents;
		$subscription->currency = strtoupper(trim($currency)) ?: 'BRL';
		$subscription->max_cycles = $max_cycles;
		$subscription->next_due_date = $next_due_date;
		$subscription->end_date = $end_date;
		$subscription->canceled_at = $canceled_at;
		$subscription->created_at = $created_at ?? new DateTime();
		$subscription->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$subscription->deleted_at = $deleted_at;

		return $subscription;
	}

	/**
	 * Sync subscription state from gateway response.
	 *
	 * @param string $provider_subscription_id External ID
	 * @param SubscriptionStatus $status Updated status
	 * @param DateTime|null $next_due_date Next due date
	 * @param DateTime|null $end_date End date
	 * @return void
	 */
	public function sync_from_gateway(
		string $provider_subscription_id,
		SubscriptionStatus $status,
		?DateTime $next_due_date = null,
		?DateTime $end_date = null
	): void
	{
		$this->provider_subscription_id = trim($provider_subscription_id);
		$this->status = $status;
		$this->next_due_date = $next_due_date;
		$this->end_date = $end_date;
		if ((string) $status === SubscriptionStatus::CANCELED && $this->canceled_at === null) {
			$this->canceled_at = new DateTime();
		}
		$this->updated_at = new DateTime();
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_order_id(): int
	{
		return $this->order_id;
	}

	public function get_reference_id(): string
	{
		return $this->reference_id;
	}

	public function get_user_id(): int
	{
		return $this->user_id;
	}

	public function get_course_id(): int
	{
		return $this->course_id;
	}

	public function get_class_id(): ?int
	{
		return $this->class_id;
	}

	public function get_product_id(): int
	{
		return $this->product_id;
	}

	public function get_payment_configuration_id(): int
	{
		return $this->payment_configuration_id;
	}

	public function get_payment_account_id(): int
	{
		return $this->payment_account_id;
	}

	public function get_cost_center_id(): ?int
	{
		return $this->cost_center_id;
	}

	public function get_payment_customer_id(): int
	{
		return $this->payment_customer_id;
	}

	public function get_provider_subscription_id(): ?string
	{
		return $this->provider_subscription_id;
	}

	public function get_status(): SubscriptionStatus
	{
		return $this->status;
	}

	public function get_interval(): string
	{
		return $this->interval;
	}

	public function get_payment_method(): string
	{
		return $this->payment_method;
	}

	public function get_amount_in_cents(): int
	{
		return $this->amount_in_cents;
	}

	public function get_currency(): string
	{
		return $this->currency;
	}

	public function get_max_cycles(): ?int
	{
		return $this->max_cycles;
	}

	public function get_next_due_date(): ?DateTime
	{
		return $this->next_due_date;
	}

	public function get_end_date(): ?DateTime
	{
		return $this->end_date;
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
