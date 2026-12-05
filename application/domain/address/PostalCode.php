<?php

namespace app\domain\address;

use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing a cached Brazilian postal code (CEP) address.
 */
final class PostalCode
{
	public const SOURCE_VIACEP = 'viacep';
	public const SOURCE_MANUAL = 'manual';

	private ?int $id = null;
	private string $postal_code;
	private ?string $street = null;
	private ?string $neighborhood = null;
	private ?string $city = null;
	private ?string $state = null;
	private string $source = self::SOURCE_VIACEP;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;

	/**
	 * Create a PostalCode domain entity.
	 *
	 * @param string $postal_code Raw or 8-digit postal code
	 * @param string|null $street Street name
	 * @param string|null $neighborhood Neighborhood
	 * @param string|null $city City name
	 * @param string|null $state Two-letter state code
	 * @param string $source Record source ('viacep'|'manual')
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 * @throws ValidationException When postal code does not contain 8 digits
	 */
	public static function create(
		string $postal_code,
		?string $street = null,
		?string $neighborhood = null,
		?string $city = null,
		?string $state = null,
		string $source = self::SOURCE_VIACEP,
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		$digits = preg_replace('/\D+/', '', $postal_code) ?? '';
		if (strlen($digits) !== 8) {
			throw new ValidationException("Invalid postal code");
		}

		$clean_state = $state !== null && trim($state) !== '' ? strtoupper(substr(trim($state), 0, 2)) : null;

		$entity = new self();
		$entity->id = $id;
		$entity->postal_code = $digits;
		$entity->street = $street !== null && trim($street) !== '' ? trim($street) : null;
		$entity->neighborhood = $neighborhood !== null && trim($neighborhood) !== '' ? trim($neighborhood) : null;
		$entity->city = $city !== null && trim($city) !== '' ? trim($city) : null;
		$entity->state = $clean_state;
		$entity->source = $source === self::SOURCE_MANUAL ? self::SOURCE_MANUAL : self::SOURCE_VIACEP;
		$entity->created_at = $created_at ?? new DateTime();
		$entity->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);

		return $entity;
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_postal_code(): string
	{
		return $this->postal_code;
	}

	public function get_street(): ?string
	{
		return $this->street;
	}

	public function get_neighborhood(): ?string
	{
		return $this->neighborhood;
	}

	public function get_city(): ?string
	{
		return $this->city;
	}

	public function get_state(): ?string
	{
		return $this->state;
	}

	public function get_source(): string
	{
		return $this->source;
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
