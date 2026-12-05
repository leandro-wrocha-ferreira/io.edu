<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw payment_customers record.
 */
final class PaymentCustomerDatabase
{
	public int $id;
	public int $user_id;
	public int $payment_account_id;
	public ?string $provider_customer_id;
	public string $document_number;
	public ?string $mobile_phone;
	public ?string $postal_code;
	public ?string $street;
	public ?string $address_number;
	public ?string $address_complement;
	public ?string $neighborhood;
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
		$this->user_id = (int) $data['user_id'];
		$this->payment_account_id = (int) $data['payment_account_id'];
		$this->provider_customer_id = !empty($data['provider_customer_id']) ? (string) $data['provider_customer_id'] : null;
		$this->document_number = (string) $data['document_number'];
		$this->mobile_phone = !empty($data['mobile_phone']) ? (string) $data['mobile_phone'] : null;
		$this->postal_code = !empty($data['postal_code']) ? (string) $data['postal_code'] : null;
		$this->street = !empty($data['street']) ? (string) $data['street'] : null;
		$this->address_number = !empty($data['address_number']) ? (string) $data['address_number'] : null;
		$this->address_complement = !empty($data['address_complement']) ? (string) $data['address_complement'] : null;
		$this->neighborhood = !empty($data['neighborhood']) ? (string) $data['neighborhood'] : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
