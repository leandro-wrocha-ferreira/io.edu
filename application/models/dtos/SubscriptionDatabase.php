<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw subscriptions record.
 */
final class SubscriptionDatabase
{
	public int $id;
	public int $order_id;
	public string $reference_id;
	public int $user_id;
	public int $course_id;
	public ?int $class_id;
	public int $product_id;
	public int $payment_configuration_id;
	public int $payment_account_id;
	public ?int $cost_center_id;
	public int $payment_customer_id;
	public ?string $provider_subscription_id;
	public string $status;
	public string $interval;
	public string $payment_method;
	public int $amount_in_cents;
	public string $currency;
	public ?int $max_cycles;
	public ?DateTime $next_due_date;
	public ?DateTime $end_date;
	public ?DateTime $canceled_at;
	public DateTime $created_at;
	public ?DateTime $updated_at;
	public ?DateTime $deleted_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->order_id = (int) $data['order_id'];
		$this->reference_id = (string) $data['reference_id'];
		$this->user_id = (int) $data['user_id'];
		$this->course_id = (int) $data['course_id'];
		$this->class_id = isset($data['class_id']) && $data['class_id'] !== '' ? (int) $data['class_id'] : null;
		$this->product_id = (int) $data['product_id'];
		$this->payment_configuration_id = (int) $data['payment_configuration_id'];
		$this->payment_account_id = (int) $data['payment_account_id'];
		$this->cost_center_id = isset($data['cost_center_id']) && $data['cost_center_id'] !== '' ? (int) $data['cost_center_id'] : null;
		$this->payment_customer_id = (int) $data['payment_customer_id'];
		$this->provider_subscription_id = !empty($data['provider_subscription_id']) ? (string) $data['provider_subscription_id'] : null;
		$this->status = (string) $data['status'];
		$this->interval = (string) $data['interval'];
		$this->payment_method = (string) $data['payment_method'];
		$this->amount_in_cents = (int) $data['amount_in_cents'];
		$this->currency = (string) ($data['currency'] ?? 'BRL');
		$this->max_cycles = isset($data['max_cycles']) && $data['max_cycles'] !== '' ? (int) $data['max_cycles'] : null;
		$this->next_due_date = !empty($data['next_due_date']) ? new DateTime((string) $data['next_due_date']) : null;
		$this->end_date = !empty($data['end_date']) ? new DateTime((string) $data['end_date']) : null;
		$this->canceled_at = !empty($data['canceled_at']) ? new DateTime((string) $data['canceled_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
