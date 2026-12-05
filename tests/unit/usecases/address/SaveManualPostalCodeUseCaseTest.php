<?php

namespace tests\unit\usecases\address;

use app\domain\address\PostalCode;
use app\usecases\address\SaveManualPostalCodeUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockPostalCodeRepository;

/**
 * Unit tests for SaveManualPostalCodeUseCase.
 */
class SaveManualPostalCodeUseCaseTest extends TestCase
{
	private MockPostalCodeRepository $repository;
	private SaveManualPostalCodeUseCase $use_case;

	protected function setUp(): void
	{
		$this->repository = new MockPostalCodeRepository();
		$this->use_case = new SaveManualPostalCodeUseCase($this->repository);
	}

	/**
	 * Test saving manual postal code when not yet cached.
	 *
	 * @return void
	 */
	public function test_saves_manual_postal_code_when_not_cached(): void
	{
		$saved = $this->use_case->execute('88000-000', 'Rua das Flores', 'Centro', 'Florianópolis', 'SC');

		$this->assertNotNull($saved);
		$this->assertSame('88000000', $saved->get_postal_code());
		$this->assertSame(PostalCode::SOURCE_MANUAL, $saved->get_source());
	}

	/**
	 * Test existing cached postal code is preserved without overwriting.
	 *
	 * @return void
	 */
	public function test_does_not_overwrite_existing_cached_postal_code(): void
	{
		$this->repository->save(PostalCode::create('01310000', 'Av. Paulista', 'Bela Vista', 'São Paulo', 'SP', PostalCode::SOURCE_VIACEP));

		$result = $this->use_case->execute('01310000', 'Outro Nome', 'Outro', 'Outra', 'RJ');

		$this->assertSame('Av. Paulista', $result->get_street());
		$this->assertSame(PostalCode::SOURCE_VIACEP, $result->get_source());
	}
}
