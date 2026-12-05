<?php

namespace app\domain\address\ports;

/**
 * Domain port for external postal code lookup services (e.g. ViaCEP).
 */
interface PostalCodeLookupPortInterface
{
	/**
	 * Lookup address details by 8-digit postal code.
	 *
	 * @param string $postal_code Eight numeric digits
	 * @return array{street: ?string, neighborhood: ?string, city: ?string, state: ?string}|null
	 */
	public function lookup(string $postal_code): ?array;
}
