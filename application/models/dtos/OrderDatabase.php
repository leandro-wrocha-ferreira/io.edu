<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw orders record.
 */
final class OrderDatabase
{
	public int $id;
	public string $reference_id;
	public string $idempotency_key;
	public int $user_id;
	public ?int $cart_id;
	public ?string $checkout_batch_reference;
	public ?int $course_id;
	public ?int $class_id;
	public ?int $product_id;
	public ?int $product_price_version_id;
	public ?int $payment_configuration_id;
	public ?int $payment_account_id;
	public ?int $cost_center_id;
	public ?int $payment_customer_id;
	public string $billing_model;
	public string $payment_method;
	public int $installments;
	public int $amount_in_cents;
	public string $currency;
	public string $status;
	public ?string $provider_order_id;
	public ?string $provider_slug;
	public array $commercial_snapshot;
	public ?string $failure_reason;
	public ?DateTime $paid_at;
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
		$this->reference_id = (string) $data['reference_id'];
		$this->idempotency_key = (string) $data['idempotency_key'];
		$this->user_id = (int) $data['user_id'];
		$this->cart_id = isset($data['cart_id']) && $data['cart_id'] !== '' ? (int) $data['cart_id'] : null;
		$this->checkout_batch_reference = !empty($data['checkout_batch_reference']) ? (string) $data['checkout_batch_reference'] : null;
		$this->course_id = isset($data['course_id']) && $data['course_id'] !== '' ? (int) $data['course_id'] : null;
		$this->class_id = isset($data['class_id']) && $data['class_id'] !== '' ? (int) $data['class_id'] : null;
		$this->product_id = isset($data['product_id']) && $data['product_id'] !== '' ? (int) $data['product_id'] : null;
		$this->product_price_version_id = isset($data['product_price_version_id']) && $data['product_price_version_id'] !== '' ? (int) $data['product_price_version_id'] : null;
		$this->payment_configuration_id = isset($data['payment_configuration_id']) && $data['payment_configuration_id'] !== '' ? (int) $data['payment_configuration_id'] : null;
		$this->payment_account_id = isset($data['payment_account_id']) && $data['payment_account_id'] !== '' ? (int) $data['payment_account_id'] : null;
		$this->cost_center_id = isset($data['cost_center_id']) && $data['cost_center_id'] !== '' ? (int) $data['cost_center_id'] : null;
		$this->payment_customer_id = isset($data['payment_customer_id']) && $data['payment_customer_id'] !== '' ? (int) $data['payment_customer_id'] : null;
		$this->billing_model = (string) $data['billing_model'];
		$this->payment_method = (string) $data['payment_method'];
		$this->installments = (int) ($data['installments'] ?? 1);
		$this->amount_in_cents = (int) $data['amount_in_cents'];
		$this->currency = (string) ($data['currency'] ?? 'BRL');
		$this->status = (string) $data['status'];
		$this->provider_order_id = !empty($data['provider_order_id']) ? (string) $data['provider_order_id'] : null;
		$this->provider_slug = !empty($data['provider_slug']) ? (string) $data['provider_slug'] : null;

		$decoded = is_string($data['commercial_snapshot'])
			? json_decode($data['commercial_snapshot'], true)
			: $data['commercial_snapshot'];
		$this->commercial_snapshot = is_array($decoded) ? $decoded : [];

		$this->failure_reason = !empty($data['failure_reason']) ? (string) $data['failure_reason'] : null;
		$this->paid_at = !empty($data['paid_at']) ? new DateTime((string) $data['paid_at']) : null;
		$this->canceled_at = !empty($data['canceled_at']) ? new DateTime((string) $data['canceled_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
