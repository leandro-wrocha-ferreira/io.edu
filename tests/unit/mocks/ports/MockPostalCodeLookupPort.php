<?php

namespace tests\unit\mocks\ports;

use app\domain\address\ports\PostalCodeLookupPortInterface;

/**
 * Configurable mock postal code lookup port for unit tests.
 */
class MockPostalCodeLookupPort implements PostalCodeLookupPortInterface
{
	/** @var array{street: ?string, neighborhood: ?string, city: ?string, state: ?string}|null */
	public ?array $next_result = null;
	public int $lookup_calls = 0;

	/**
	 * {@inheritDoc}
	 */
	public function lookup(string $postal_code): ?array
	{
		$this->lookup_calls++;
		return $this->next_result;
	}
}
