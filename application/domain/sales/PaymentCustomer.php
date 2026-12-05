<?php

namespace app\domain\sales;

use app\domain\exceptions\ValidationException;
use app\domain\sales\value_objects\CpfCnpj;
use DateTime;

/**
 * Domain entity representing a student's customer profile linked to a payment account.
 */
final class PaymentCustomer
{
	private ?int $id = null;
	private int $user_id;
	private int $payment_account_id;
	private ?string $provider_customer_id = null;
	private CpfCnpj $document_number;
	private ?string $mobile_phone = null;
	private ?string $postal_code = null;
	private ?string $street = null;
	private ?string $address_number = null;
	private ?string $address_complement = null;
	private ?string $neighborhood = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;

	/**
	 * Create a PaymentCustomer domain entity.
	 *
	 * @param int $user_id Student user ID
	 * @param int $payment_account_id Payment account ID
	 * @param CpfCnpj $document_number Validated CPF/CNPJ
	 * @param string|null $provider_customer_id External gateway customer ID
	 * @param string|null $mobile_phone Mobile phone digits
	 * @param string|null $postal_code Postal code
	 * @param string|null $street Street name
	 * @param string|null $address_number Street number
	 * @param string|null $address_complement Address complement
	 * @param string|null $neighborhood Neighborhood
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 * @throws ValidationException When IDs are invalid
	 */
	public static function create(
		int $user_id,
		int $payment_account_id,
		CpfCnpj $document_number,
		?string $provider_customer_id = null,
		?string $mobile_phone = null,
		?string $postal_code = null,
		?string $street = null,
		?string $address_number = null,
		?string $address_complement = null,
		?string $neighborhood = null,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		if ($user_id <= 0 || $payment_account_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$customer = new self();
		$customer->id = $id;
		$customer->user_id = $user_id;
		$customer->payment_account_id = $payment_account_id;
		$customer->provider_customer_id = $provider_customer_id !== null && trim($provider_customer_id) !== '' ? trim($provider_customer_id) : null;
		$customer->document_number = $document_number;
		$customer->mobile_phone = self::normalize_digits_or_null($mobile_phone);
		$customer->postal_code = self::normalize_digits_or_null($postal_code);
		$customer->street = self::trim_or_null($street);
		$customer->address_number = self::trim_or_null($address_number);
		$customer->address_complement = self::trim_or_null($address_complement);
		$customer->neighborhood = self::trim_or_null($neighborhood);
		$customer->created_at = $created_at ?? new DateTime();
		$customer->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);

		return $customer;
	}

	/**
	 * Update billing details and optional external customer ID.
	 *
	 * @param CpfCnpj $document_number Validated CPF/CNPJ
	 * @param string|null $mobile_phone Mobile phone
	 * @param string|null $postal_code Postal code
	 * @param string|null $street Street
	 * @param string|null $address_number Number
	 * @param string|null $address_complement Complement
	 * @param string|null $neighborhood Neighborhood
	 * @return void
	 */
	public function update_billing_details(
		CpfCnpj $document_number,
		?string $mobile_phone,
		?string $postal_code,
		?string $street,
		?string $address_number,
		?string $address_complement,
		?string $neighborhood
	): void
	{
		$this->document_number = $document_number;
		$this->mobile_phone = self::normalize_digits_or_null($mobile_phone);
		$this->postal_code = self::normalize_digits_or_null($postal_code);
		$this->street = self::trim_or_null($street);
		$this->address_number = self::trim_or_null($address_number);
		$this->address_complement = self::trim_or_null($address_complement);
		$this->neighborhood = self::trim_or_null($neighborhood);
		$this->updated_at = new DateTime();
	}

	/**
	 * Attach external gateway customer ID once resolved.
	 *
	 * @param string $provider_customer_id Gateway customer ID
	 * @return void
	 */
	public function attach_provider_customer_id(string $provider_customer_id): void
	{
		$clean = trim($provider_customer_id);
		if ($clean !== '') {
			$this->provider_customer_id = $clean;
			$this->updated_at = new DateTime();
		}
	}

	/**
	 * Check whether address and phone required for credit card holder are present.
	 *
	 * @return bool
	 */
	public function has_complete_cardholder_address(): bool
	{
		return $this->postal_code !== null
			&& $this->address_number !== null
			&& $this->mobile_phone !== null;
	}

	private static function normalize_digits_or_null(?string $value): ?string
	{
		if ($value === null) {
			return null;
		}
		$digits = preg_replace('/\D+/', '', $value) ?? '';
		return $digits !== '' ? $digits : null;
	}

	private static function trim_or_null(?string $value): ?string
	{
		if ($value === null) {
			return null;
		}
		$clean = trim($value);
		return $clean !== '' ? $clean : null;
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_user_id(): int
	{
		return $this->user_id;
	}

	public function get_payment_account_id(): int
	{
		return $this->payment_account_id;
	}

	public function get_provider_customer_id(): ?string
	{
		return $this->provider_customer_id;
	}

	public function get_document_number(): CpfCnpj
	{
		return $this->document_number;
	}

	public function get_mobile_phone(): ?string
	{
		return $this->mobile_phone;
	}

	public function get_postal_code(): ?string
	{
		return $this->postal_code;
	}

	public function get_street(): ?string
	{
		return $this->street;
	}

	public function get_address_number(): ?string
	{
		return $this->address_number;
	}

	public function get_address_complement(): ?string
	{
		return $this->address_complement;
	}

	public function get_neighborhood(): ?string
	{
		return $this->neighborhood;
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
