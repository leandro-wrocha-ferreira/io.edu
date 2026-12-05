<?php

namespace app\domain\sales;

use app\domain\exceptions\ValidationException;
use app\domain\sales\value_objects\ChargeStatus;
use DateTime;

/**
 * Domain entity representing an individual gateway Charge (PIX, Boleto, or Card installment).
 */
final class Charge
{
	private ?int $id = null;
	private ?int $order_id = null;
	private ?int $subscription_id = null;
	private ?int $subscription_cycle_id = null;
	private int $payment_account_id;
	private string $provider_charge_id;
	private ?string $provider_order_id = null;
	private ?string $provider_subscription_id = null;
	private ?string $provider_cycle_id = null;
	private ?string $reference_id = null;
	private string $payment_method;
	private ChargeStatus $status;
	private int $amount_in_cents;
	private ?int $paid_amount_in_cents = null;
	private ?int $refunded_amount_in_cents = null;
	private string $currency = 'BRL';
	private ?int $installment_number = null;
	private ?DateTime $due_date = null;
	private ?DateTime $paid_at = null;
	private ?DateTime $refunded_at = null;
	private ?string $pix_copy_paste = null;
	private ?string $pix_qr_code_base64 = null;
	private ?DateTime $pix_expires_at = null;
	private ?string $boleto_digitable_line = null;
	private ?string $boleto_barcode = null;
	private ?string $boleto_pdf_url = null;
	private ?string $boleto_our_number = null;
	private ?string $card_brand = null;
	private ?string $card_last_four = null;
	private ?string $card_token = null;
	private ?string $payment_url = null;
	private ?string $receipt_url = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;

	/**
	 * Create a Charge domain entity.
	 *
	 * @param int $payment_account_id Payment account ID
	 * @param string $provider_charge_id External charge ID
	 * @param string $payment_method Payment method ('pix'|'boleto'|'credit_card')
	 * @param ChargeStatus $status Charge status
	 * @param int $amount_in_cents Amount in cents
	 * @param string $currency Currency ISO code
	 * @param int|null $order_id Local order ID
	 * @param int|null $subscription_id Local subscription ID
	 * @param int|null $subscription_cycle_id Local cycle ID
	 * @param string|null $provider_order_id External order ID
	 * @param string|null $provider_subscription_id External subscription ID
	 * @param string|null $provider_cycle_id External cycle ID
	 * @param string|null $reference_id Reference ID
	 * @param int|null $paid_amount_in_cents Paid amount in cents
	 * @param int|null $refunded_amount_in_cents Refunded amount in cents
	 * @param int|null $installment_number Installment number
	 * @param DateTime|null $due_date Due date
	 * @param DateTime|null $paid_at Payment timestamp
	 * @param DateTime|null $refunded_at Refund timestamp
	 * @param string|null $pix_copy_paste PIX copy-paste payload
	 * @param string|null $pix_qr_code_base64 PIX QR code base64
	 * @param DateTime|null $pix_expires_at PIX expiration
	 * @param string|null $boleto_digitable_line Boleto digitable line
	 * @param string|null $boleto_barcode Boleto barcode
	 * @param string|null $boleto_pdf_url Boleto PDF URL
	 * @param string|null $boleto_our_number Boleto our number
	 * @param string|null $card_brand Card brand
	 * @param string|null $card_last_four Card last 4 digits
	 * @param string|null $card_token Card token
	 * @param string|null $payment_url Payment URL
	 * @param string|null $receipt_url Receipt URL
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 * @throws ValidationException When required values are invalid
	 */
	public static function create(
		int $payment_account_id,
		string $provider_charge_id,
		string $payment_method,
		ChargeStatus $status,
		int $amount_in_cents,
		string $currency = 'BRL',
		?int $order_id = null,
		?int $subscription_id = null,
		?int $subscription_cycle_id = null,
		?string $provider_order_id = null,
		?string $provider_subscription_id = null,
		?string $provider_cycle_id = null,
		?string $reference_id = null,
		?int $paid_amount_in_cents = null,
		?int $refunded_amount_in_cents = null,
		?int $installment_number = null,
		?DateTime $due_date = null,
		?DateTime $paid_at = null,
		?DateTime $refunded_at = null,
		?string $pix_copy_paste = null,
		?string $pix_qr_code_base64 = null,
		?DateTime $pix_expires_at = null,
		?string $boleto_digitable_line = null,
		?string $boleto_barcode = null,
		?string $boleto_pdf_url = null,
		?string $boleto_our_number = null,
		?string $card_brand = null,
		?string $card_last_four = null,
		?string $card_token = null,
		?string $payment_url = null,
		?string $receipt_url = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		if ($payment_account_id <= 0 || trim($provider_charge_id) === '') {
			throw new ValidationException("Validation failed");
		}

		$charge = new self();
		$charge->id = $id;
		$charge->order_id = $order_id;
		$charge->subscription_id = $subscription_id;
		$charge->subscription_cycle_id = $subscription_cycle_id;
		$charge->payment_account_id = $payment_account_id;
		$charge->provider_charge_id = trim($provider_charge_id);
		$charge->provider_order_id = $provider_order_id;
		$charge->provider_subscription_id = $provider_subscription_id;
		$charge->provider_cycle_id = $provider_cycle_id;
		$charge->reference_id = $reference_id;
		$charge->payment_method = $payment_method;
		$charge->status = $status;
		$charge->amount_in_cents = $amount_in_cents;
		$charge->paid_amount_in_cents = $paid_amount_in_cents;
		$charge->refunded_amount_in_cents = $refunded_amount_in_cents;
		$charge->currency = strtoupper(trim($currency)) ?: 'BRL';
		$charge->installment_number = $installment_number;
		$charge->due_date = $due_date;
		$charge->paid_at = $paid_at;
		$charge->refunded_at = $refunded_at;
		$charge->pix_copy_paste = $pix_copy_paste;
		$charge->pix_qr_code_base64 = $pix_qr_code_base64;
		$charge->pix_expires_at = $pix_expires_at;
		$charge->boleto_digitable_line = $boleto_digitable_line;
		$charge->boleto_barcode = $boleto_barcode;
		$charge->boleto_pdf_url = $boleto_pdf_url;
		$charge->boleto_our_number = $boleto_our_number;
		$charge->card_brand = $card_brand;
		$charge->card_last_four = $card_last_four;
		$charge->card_token = $card_token;
		$charge->payment_url = $payment_url;
		$charge->receipt_url = $receipt_url;
		$charge->created_at = $created_at ?? new DateTime();
		$charge->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);

		return $charge;
	}

	/**
	 * Synchronize charge financial state from authoritative gateway data, preserving paid_at.
	 *
	 * @param ChargeStatus $status Updated charge status
	 * @param int|null $paid_amount_in_cents Paid amount
	 * @param int|null $refunded_amount_in_cents Refunded amount
	 * @param DateTime|null $paid_at Paid timestamp
	 * @param DateTime|null $refunded_at Refunded timestamp
	 * @param string|null $payment_url Payment URL
	 * @param string|null $receipt_url Receipt URL
	 * @return void
	 */
	public function sync_from_gateway(
		ChargeStatus $status,
		?int $paid_amount_in_cents = null,
		?int $refunded_amount_in_cents = null,
		?DateTime $paid_at = null,
		?DateTime $refunded_at = null,
		?string $payment_url = null,
		?string $receipt_url = null
	): void
	{
		$this->status = $status;
		if ($paid_amount_in_cents !== null) {
			$this->paid_amount_in_cents = $paid_amount_in_cents;
		}
		if ($refunded_amount_in_cents !== null) {
			$this->refunded_amount_in_cents = $refunded_amount_in_cents;
		}
		if ($paid_at !== null && $this->paid_at === null) {
			$this->paid_at = $paid_at;
		}
		if ($refunded_at !== null) {
			$this->refunded_at = $refunded_at;
		}
		if ($payment_url !== null) {
			$this->payment_url = $payment_url;
		}
		if ($receipt_url !== null) {
			$this->receipt_url = $receipt_url;
		}
		$this->updated_at = new DateTime();
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_order_id(): ?int
	{
		return $this->order_id;
	}

	public function get_subscription_id(): ?int
	{
		return $this->subscription_id;
	}

	public function get_subscription_cycle_id(): ?int
	{
		return $this->subscription_cycle_id;
	}

	public function get_payment_account_id(): int
	{
		return $this->payment_account_id;
	}

	public function get_provider_charge_id(): string
	{
		return $this->provider_charge_id;
	}

	public function get_provider_order_id(): ?string
	{
		return $this->provider_order_id;
	}

	public function get_provider_subscription_id(): ?string
	{
		return $this->provider_subscription_id;
	}

	public function get_provider_cycle_id(): ?string
	{
		return $this->provider_cycle_id;
	}

	public function get_reference_id(): ?string
	{
		return $this->reference_id;
	}

	public function get_payment_method(): string
	{
		return $this->payment_method;
	}

	public function get_status(): ChargeStatus
	{
		return $this->status;
	}

	public function get_amount_in_cents(): int
	{
		return $this->amount_in_cents;
	}

	public function get_paid_amount_in_cents(): ?int
	{
		return $this->paid_amount_in_cents;
	}

	public function get_refunded_amount_in_cents(): ?int
	{
		return $this->refunded_amount_in_cents;
	}

	public function get_currency(): string
	{
		return $this->currency;
	}

	public function get_installment_number(): ?int
	{
		return $this->installment_number;
	}

	public function get_due_date(): ?DateTime
	{
		return $this->due_date;
	}

	public function get_paid_at(): ?DateTime
	{
		return $this->paid_at;
	}

	public function get_refunded_at(): ?DateTime
	{
		return $this->refunded_at;
	}

	public function get_pix_copy_paste(): ?string
	{
		return $this->pix_copy_paste;
	}

	public function get_pix_qr_code_base64(): ?string
	{
		return $this->pix_qr_code_base64;
	}

	public function get_pix_expires_at(): ?DateTime
	{
		return $this->pix_expires_at;
	}

	public function get_boleto_digitable_line(): ?string
	{
		return $this->boleto_digitable_line;
	}

	public function get_boleto_barcode(): ?string
	{
		return $this->boleto_barcode;
	}

	public function get_boleto_pdf_url(): ?string
	{
		return $this->boleto_pdf_url;
	}

	public function get_boleto_our_number(): ?string
	{
		return $this->boleto_our_number;
	}

	public function get_card_brand(): ?string
	{
		return $this->card_brand;
	}

	public function get_card_last_four(): ?string
	{
		return $this->card_last_four;
	}

	public function get_card_token(): ?string
	{
		return $this->card_token;
	}

	public function get_payment_url(): ?string
	{
		return $this->payment_url;
	}

	public function get_receipt_url(): ?string
	{
		return $this->receipt_url;
	}

	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}
}
