<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw postal_codes record.
 */
final class PostalCodeDatabase
{
	public int $id;
	public string $postal_code;
	public ?string $street;
	public ?string $neighborhood;
	public ?string $city;
	public ?string $state;
	public string $source;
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
		$this->postal_code = (string) $data['postal_code'];
		$this->street = !empty($data['street']) ? (string) $data['street'] : null;
		$this->neighborhood = !empty($data['neighborhood']) ? (string) $data['neighborhood'] : null;
		$this->city = !empty($data['city']) ? (string) $data['city'] : null;
		$this->state = !empty($data['state']) ? (string) $data['state'] : null;
		$this->source = !empty($data['source']) ? (string) $data['source'] : 'viacep';
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
