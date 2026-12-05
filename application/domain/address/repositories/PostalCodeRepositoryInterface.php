<?php

namespace app\domain\address\repositories;

use app\domain\address\PostalCode;

/**
 * Repository interface for PostalCode persistence.
 */
interface PostalCodeRepositoryInterface
{
	/**
	 * Find a cached postal code by its 8-digit code.
	 *
	 * @param string $postal_code Eight numeric digits
	 * @return PostalCode|null
	 */
	public function find_by_code(string $postal_code): ?PostalCode;

	/**
	 * Save (insert or update) a postal code record.
	 *
	 * @param PostalCode $postal_code PostalCode entity
	 * @return PostalCode
	 */
	public function save(PostalCode $postal_code): PostalCode;
}
