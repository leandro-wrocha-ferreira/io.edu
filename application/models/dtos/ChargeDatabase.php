<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw charges record.
 */
final class ChargeDatabase
{
	public int $id;
	public ?int $order_id;
	public ?int $subscription_id;
	public ?int $subscription_cycle_id;
	public int $payment_account_id;
	public string $provider_charge_id;
	public ?string $provider_order_id;
	public ?string $provider_subscription_id;
	public ?string $provider_cycle_id;
	public ?string $reference_id;
	public string $payment_method;
	public string $status;
	public int $amount_in_cents;
	public ?int $paid_amount_in_cents;
	public ?int $refunded_amount_in_cents;
	public string $currency;
	public ?int $installment_number;
	public ?DateTime $due_date;
	public ?DateTime $paid_at;
	public ?DateTime $refunded_at;
	public ?string $pix_copy_paste;
	public ?string $pix_qr_code_base64;
	public ?DateTime $pix_expires_at;
	public ?string $boleto_digitable_line;
	public ?string $boleto_barcode;
	public ?string $boleto_pdf_url;
	public ?string $boleto_our_number;
	public ?string $card_brand;
	public ?string $card_last_four;
	public ?string $card_token;
	public ?string $payment_url;
	public ?string $receipt_url;
	public DateTime $created_at;
	public ?DateTime $updated_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->order_id = isset($data['order_id']) && $data['order_id'] !== '' ? (int) $data['order_id'] : null;
		$this->subscription_id = isset($data['subscription_id']) && $data['subscription_id'] !== '' ? (int) $data['subscription_id'] : null;
		$this->subscription_cycle_id = isset($data['subscription_cycle_id']) && $data['subscription_cycle_id'] !== '' ? (int) $data['subscription_cycle_id'] : null;
		$this->payment_account_id = (int) $data['payment_account_id'];
		$this->provider_charge_id = (string) $data['provider_charge_id'];
		$this->provider_order_id = !empty($data['provider_order_id']) ? (string) $data['provider_order_id'] : null;
		$this->provider_subscription_id = !empty($data['provider_subscription_id']) ? (string) $data['provider_subscription_id'] : null;
		$this->provider_cycle_id = !empty($data['provider_cycle_id']) ? (string) $data['provider_cycle_id'] : null;
		$this->reference_id = !empty($data['reference_id']) ? (string) $data['reference_id'] : null;
		$this->payment_method = (string) $data['payment_method'];
		$this->status = (string) $data['status'];
		$this->amount_in_cents = (int) $data['amount_in_cents'];
		$this->paid_amount_in_cents = isset($data['paid_amount_in_cents']) && $data['paid_amount_in_cents'] !== '' ? (int) $data['paid_amount_in_cents'] : null;
		$this->refunded_amount_in_cents = isset($data['refunded_amount_in_cents']) && $data['refunded_amount_in_cents'] !== '' ? (int) $data['refunded_amount_in_cents'] : null;
		$this->currency = (string) ($data['currency'] ?? 'BRL');
		$this->installment_number = isset($data['installment_number']) && $data['installment_number'] !== '' ? (int) $data['installment_number'] : null;
		$this->due_date = !empty($data['due_date']) ? new DateTime((string) $data['due_date']) : null;
		$this->paid_at = !empty($data['paid_at']) ? new DateTime((string) $data['paid_at']) : null;
		$this->refunded_at = !empty($data['refunded_at']) ? new DateTime((string) $data['refunded_at']) : null;
		$this->pix_copy_paste = !empty($data['pix_copy_paste']) ? (string) $data['pix_copy_paste'] : null;
		$this->pix_qr_code_base64 = !empty($data['pix_qr_code_base64']) ? (string) $data['pix_qr_code_base64'] : null;
		$this->pix_expires_at = !empty($data['pix_expires_at']) ? new DateTime((string) $data['pix_expires_at']) : null;
		$this->boleto_digitable_line = !empty($data['boleto_digitable_line']) ? (string) $data['boleto_digitable_line'] : null;
		$this->boleto_barcode = !empty($data['boleto_barcode']) ? (string) $data['boleto_barcode'] : null;
		$this->boleto_pdf_url = !empty($data['boleto_pdf_url']) ? (string) $data['boleto_pdf_url'] : null;
		$this->boleto_our_number = !empty($data['boleto_our_number']) ? (string) $data['boleto_our_number'] : null;
		$this->card_brand = !empty($data['card_brand']) ? (string) $data['card_brand'] : null;
		$this->card_last_four = !empty($data['card_last_four']) ? (string) $data['card_last_four'] : null;
		$this->card_token = !empty($data['card_token']) ? (string) $data['card_token'] : null;
		$this->payment_url = !empty($data['payment_url']) ? (string) $data['payment_url'] : null;
		$this->receipt_url = !empty($data['receipt_url']) ? (string) $data['receipt_url'] : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
