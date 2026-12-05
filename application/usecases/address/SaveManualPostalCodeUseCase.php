<?php

namespace app\usecases\address;

use app\domain\address\PostalCode;
use app\domain\address\repositories\PostalCodeRepositoryInterface;

/**
 * Use case for saving a manually entered postal code address when not yet cached.
 */
class SaveManualPostalCodeUseCase
{
	private PostalCodeRepositoryInterface $postal_code_repository;

	/**
	 * Constructor.
	 *
	 * @param PostalCodeRepositoryInterface $postal_code_repository
	 */
	public function __construct(PostalCodeRepositoryInterface $postal_code_repository)
	{
		$this->postal_code_repository = $postal_code_repository;
	}

	/**
	 * Persist postal code address in cache if valid and not already stored.
	 *
	 * @param string $raw_postal_code Raw CEP input
	 * @param string|null $street Street name
	 * @param string|null $neighborhood Neighborhood
	 * @param string|null $city City name
	 * @param string|null $state Two-letter state code
	 * @return PostalCode|null
	 */
	public function execute(
		string $raw_postal_code,
		?string $street,
		?string $neighborhood,
		?string $city,
		?string $state
	): ?PostalCode
	{
		$digits = preg_replace('/\D+/', '', $raw_postal_code) ?? '';
		if (strlen($digits) !== 8) {
			return null;
		}

		$existing = $this->postal_code_repository->find_by_code($digits);
		if ($existing !== null) {
			return $existing;
		}

		$has_address_data = trim((string) $street) !== ''
			|| trim((string) $neighborhood) !== ''
			|| trim((string) $city) !== '';

		if (!$has_address_data) {
			return null;
		}

		$entity = PostalCode::create(
			$digits,
			$street,
			$neighborhood,
			$city,
			$state,
			PostalCode::SOURCE_MANUAL
		);

		return $this->postal_code_repository->save($entity);
	}
}
