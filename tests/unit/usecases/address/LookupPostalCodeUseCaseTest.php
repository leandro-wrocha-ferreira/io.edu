<?php

namespace tests\unit\usecases\address;

use app\domain\address\PostalCode;
use app\domain\exceptions\ValidationException;
use app\usecases\address\LookupPostalCodeUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockPostalCodeLookupPort;
use tests\unit\mocks\repositories\MockPostalCodeRepository;

/**
 * Unit tests for LookupPostalCodeUseCase.
 */
class LookupPostalCodeUseCaseTest extends TestCase
{
	private MockPostalCodeRepository $repository;
	private MockPostalCodeLookupPort $lookup_port;
	private LookupPostalCodeUseCase $use_case;

	protected function setUp(): void
	{
		$this->repository = new MockPostalCodeRepository();
		$this->lookup_port = new MockPostalCodeLookupPort();
		$this->use_case = new LookupPostalCodeUseCase($this->repository, $this->lookup_port);
	}

	/**
	 * Test database cache hit avoids calling external API.
	 *
	 * @return void
	 */
	public function test_returns_cached_postal_code_without_calling_external_api(): void
	{
		$this->repository->save(PostalCode::create('01310000', 'Av. Paulista', 'Bela Vista', 'São Paulo', 'SP', PostalCode::SOURCE_VIACEP));

		$result = $this->use_case->execute('01310-000');

		$this->assertTrue($result['found']);
		$this->assertSame('database', $result['source']);
		$this->assertSame('Av. Paulista', $result['postal_code']->get_street());
		$this->assertSame(0, $this->lookup_port->lookup_calls);
	}

	/**
	 * Test external API hit persists postal code in database cache.
	 *
	 * @return void
	 */
	public function test_queries_api_and_saves_to_database_on_cache_miss(): void
	{
		$this->lookup_port->next_result = [
			'street' => 'Rua Augusta',
			'neighborhood' => 'Consolação',
			'city' => 'São Paulo',
			'state' => 'SP',
		];

		$result = $this->use_case->execute('01305100');

		$this->assertTrue($result['found']);
		$this->assertSame('viacep', $result['source']);
		$this->assertSame(1, $this->lookup_port->lookup_calls);
		$this->assertNotNull($this->repository->find_by_code('01305100'));
	}

	/**
	 * Test API miss returns found false so user can fill manually.
	 *
	 * @return void
	 */
	public function test_returns_not_found_when_api_returns_null(): void
	{
		$this->lookup_port->next_result = null;

		$result = $this->use_case->execute('99999999');

		$this->assertFalse($result['found']);
		$this->assertNull($result['postal_code']);
	}

	/**
	 * Test invalid postal code format throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_postal_code_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->use_case->execute('123');
	}
}
