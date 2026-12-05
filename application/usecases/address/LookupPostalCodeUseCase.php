<?php

namespace app\usecases\address;

use app\domain\address\ports\PostalCodeLookupPortInterface;
use app\domain\address\PostalCode;
use app\domain\address\repositories\PostalCodeRepositoryInterface;
use app\domain\exceptions\ValidationException;

/**
 * Use case for looking up a postal code in local database cache first, falling back to ViaCEP API.
 */
class LookupPostalCodeUseCase
{
	private PostalCodeRepositoryInterface $postal_code_repository;
	private PostalCodeLookupPortInterface $lookup_port;

	/**
	 * Constructor.
	 *
	 * @param PostalCodeRepositoryInterface $postal_code_repository
	 * @param PostalCodeLookupPortInterface $lookup_port
	 */
	public function __construct(
		PostalCodeRepositoryInterface $postal_code_repository,
		PostalCodeLookupPortInterface $lookup_port
	)
	{
		$this->postal_code_repository = $postal_code_repository;
		$this->lookup_port = $lookup_port;
	}

	/**
	 * Lookup postal code and cache API hits in database.
	 *
	 * @param string $raw_postal_code Raw CEP input
	 * @return array{found: bool, source: ?string, postal_code: ?PostalCode}
	 * @throws ValidationException When postal code format is invalid
	 */
	public function execute(string $raw_postal_code): array
	{
		$digits = preg_replace('/\D+/', '', $raw_postal_code) ?? '';
		if (strlen($digits) !== 8) {
			throw new ValidationException("Invalid postal code");
		}

		$cached = $this->postal_code_repository->find_by_code($digits);
		if ($cached !== null) {
			return [
				'found' => true,
				'source' => 'database',
				'postal_code' => $cached,
			];
		}

		$remote = $this->lookup_port->lookup($digits);
		if ($remote === null) {
			return [
				'found' => false,
				'source' => null,
				'postal_code' => null,
			];
		}

		$entity = PostalCode::create(
			$digits,
			$remote['street'] ?? null,
			$remote['neighborhood'] ?? null,
			$remote['city'] ?? null,
			$remote['state'] ?? null,
			PostalCode::SOURCE_VIACEP
		);

		$saved = $this->postal_code_repository->save($entity);

		return [
			'found' => true,
			'source' => PostalCode::SOURCE_VIACEP,
			'postal_code' => $saved,
		];
	}
}
