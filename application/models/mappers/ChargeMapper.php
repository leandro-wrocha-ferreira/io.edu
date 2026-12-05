<?php

namespace app\models\mappers;

use app\domain\sales\Charge;
use app\domain\sales\value_objects\ChargeStatus;
use app\models\dtos\ChargeDatabase;

/**
 * Mapper for converting between ChargeDatabase DTOs and Charge entities.
 */
class ChargeMapper
{
	/**
	 * Convert a database DTO into a Charge domain entity.
	 *
	 * @param ChargeDatabase $row Raw database DTO
	 * @return Charge
	 */
	public static function to_entity(ChargeDatabase $row): Charge
	{
		return Charge::create(
			$row->payment_account_id,
			$row->provider_charge_id,
			$row->payment_method,
			new ChargeStatus($row->status),
			$row->amount_in_cents,
			$row->currency,
			$row->order_id,
			$row->subscription_id,
			$row->subscription_cycle_id,
			$row->provider_order_id,
			$row->provider_subscription_id,
			$row->provider_cycle_id,
			$row->reference_id,
			$row->paid_amount_in_cents,
			$row->refunded_amount_in_cents,
			$row->installment_number,
			$row->due_date,
			$row->paid_at,
			$row->refunded_at,
			$row->pix_copy_paste,
			$row->pix_qr_code_base64,
			$row->pix_expires_at,
			$row->boleto_digitable_line,
			$row->boleto_barcode,
			$row->boleto_pdf_url,
			$row->boleto_our_number,
			$row->card_brand,
			$row->card_last_four,
			$row->card_token,
			$row->payment_url,
			$row->receipt_url,
			$row->id,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Convert multiple database rows into Charge entities.
	 *
	 * @param array<array<string, mixed>> $rows Raw database rows
	 * @return array<Charge>
	 */
	public static function to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new ChargeDatabase($row));
		}

		return $entities;
	}

	/**
	 * Map a Charge entity to database array for insert/update.
	 *
	 * @param Charge $charge Charge entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(Charge $charge): array
	{
		return [
			'order_id' => $charge->get_order_id(),
			'subscription_id' => $charge->get_subscription_id(),
			'subscription_cycle_id' => $charge->get_subscription_cycle_id(),
			'payment_account_id' => $charge->get_payment_account_id(),
			'provider_charge_id' => $charge->get_provider_charge_id(),
			'provider_order_id' => $charge->get_provider_order_id(),
			'provider_subscription_id' => $charge->get_provider_subscription_id(),
			'provider_cycle_id' => $charge->get_provider_cycle_id(),
			'reference_id' => $charge->get_reference_id(),
			'payment_method' => $charge->get_payment_method(),
			'status' => (string) $charge->get_status(),
			'amount_in_cents' => $charge->get_amount_in_cents(),
			'paid_amount_in_cents' => $charge->get_paid_amount_in_cents(),
			'refunded_amount_in_cents' => $charge->get_refunded_amount_in_cents(),
			'currency' => $charge->get_currency(),
			'installment_number' => $charge->get_installment_number(),
			'due_date' => $charge->get_due_date()?->format('Y-m-d H:i:s'),
			'paid_at' => $charge->get_paid_at()?->format('Y-m-d H:i:s'),
			'refunded_at' => $charge->get_refunded_at()?->format('Y-m-d H:i:s'),
			'pix_copy_paste' => $charge->get_pix_copy_paste(),
			'pix_qr_code_base64' => $charge->get_pix_qr_code_base64(),
			'pix_expires_at' => $charge->get_pix_expires_at()?->format('Y-m-d H:i:s'),
			'boleto_digitable_line' => $charge->get_boleto_digitable_line(),
			'boleto_barcode' => $charge->get_boleto_barcode(),
			'boleto_pdf_url' => $charge->get_boleto_pdf_url(),
			'boleto_our_number' => $charge->get_boleto_our_number(),
			'card_brand' => $charge->get_card_brand(),
			'card_last_four' => $charge->get_card_last_four(),
			'card_token' => $charge->get_card_token(),
			'payment_url' => $charge->get_payment_url(),
			'receipt_url' => $charge->get_receipt_url(),
		];
	}

	/**
	 * Map a Charge entity to database array for update.
	 *
	 * @param Charge $charge Charge entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(Charge $charge): array
	{
		return self::to_database_create($charge);
	}
}
