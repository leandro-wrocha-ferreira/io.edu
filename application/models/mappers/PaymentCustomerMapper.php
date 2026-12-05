<?php

namespace app\models\mappers;

use app\domain\sales\PaymentCustomer;
use app\domain\sales\value_objects\CpfCnpj;
use app\models\dtos\PaymentCustomerDatabase;

/**
 * Mapper for converting between PaymentCustomerDatabase DTOs and PaymentCustomer entities.
 */
class PaymentCustomerMapper
{
	/**
	 * Convert a database DTO into a PaymentCustomer domain entity.
	 *
	 * @param PaymentCustomerDatabase $row Raw database DTO
	 * @return PaymentCustomer
	 */
	public static function to_entity(PaymentCustomerDatabase $row): PaymentCustomer
	{
		return PaymentCustomer::create(
			$row->user_id,
			$row->payment_account_id,
			new CpfCnpj($row->document_number),
			$row->provider_customer_id,
			$row->mobile_phone,
			$row->postal_code,
			$row->street,
			$row->address_number,
			$row->address_complement,
			$row->neighborhood,
			$row->id,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Map a PaymentCustomer entity to database array for insert/update.
	 *
	 * @param PaymentCustomer $customer PaymentCustomer entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(PaymentCustomer $customer): array
	{
		return [
			'user_id' => $customer->get_user_id(),
			'payment_account_id' => $customer->get_payment_account_id(),
			'provider_customer_id' => $customer->get_provider_customer_id(),
			'document_number' => (string) $customer->get_document_number(),
			'mobile_phone' => $customer->get_mobile_phone(),
			'postal_code' => $customer->get_postal_code(),
			'street' => $customer->get_street(),
			'address_number' => $customer->get_address_number(),
			'address_complement' => $customer->get_address_complement(),
			'neighborhood' => $customer->get_neighborhood(),
		];
	}

	/**
	 * Map a PaymentCustomer entity to database array for update.
	 *
	 * @param PaymentCustomer $customer PaymentCustomer entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(PaymentCustomer $customer): array
	{
		return self::to_database_create($customer);
	}
}
