<?php

namespace app\models\mappers;

use app\domain\address\PostalCode;
use app\models\dtos\PostalCodeDatabase;

/**
 * Mapper for converting between PostalCodeDatabase DTOs and PostalCode entities.
 */
class PostalCodeMapper
{
	/**
	 * Convert a database DTO into a PostalCode domain entity.
	 *
	 * @param PostalCodeDatabase $row Raw database DTO
	 * @return PostalCode
	 */
	public static function to_entity(PostalCodeDatabase $row): PostalCode
	{
		return PostalCode::create(
			$row->postal_code,
			$row->street,
			$row->neighborhood,
			$row->city,
			$row->state,
			$row->source,
			$row->id,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Map a PostalCode entity to database array for insert.
	 *
	 * @param PostalCode $postal_code PostalCode entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(PostalCode $postal_code): array
	{
		return [
			'postal_code' => $postal_code->get_postal_code(),
			'street' => $postal_code->get_street(),
			'neighborhood' => $postal_code->get_neighborhood(),
			'city' => $postal_code->get_city(),
			'state' => $postal_code->get_state(),
			'source' => $postal_code->get_source(),
		];
	}

	/**
	 * Map a PostalCode entity to database array for update.
	 *
	 * @param PostalCode $postal_code PostalCode entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(PostalCode $postal_code): array
	{
		return self::to_database_create($postal_code);
	}
}
