<?php

namespace tests\unit\usecases\certificate;

use app\domain\certificate\Certificate;
use app\domain\certificate\value_objects\ValidationCode;
use app\domain\exceptions\ValidationException;
use app\usecases\certificate\VerifyCertificateAuthenticityUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCertificateRepository;

/**
 * Unit tests for VerifyCertificateAuthenticityUseCase.
 */
class VerifyCertificateAuthenticityUseCaseTest extends TestCase
{
	private MockCertificateRepository $certificate_repository;
	private VerifyCertificateAuthenticityUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->certificate_repository = new MockCertificateRepository();
		$this->use_case = new VerifyCertificateAuthenticityUseCase($this->certificate_repository);
	}

	/**
	 * Test valid existing validation code returns found true and certificate snapshots.
	 *
	 * @return void
	 */
	public function test_finds_certificate_with_normalized_validation_code(): void
	{
		$this->certificate_repository->save(Certificate::create(
			10,
			20,
			30,
			new ValidationCode('CERT-1A2B-3C4D-5E6F'),
			'Fernanda Costa',
			'Engenharia de Dados',
			50,
			'io.edu',
			new DateTime('2026-11-28 09:00:00')
		));

		$result = $this->use_case->execute('  cert-1a2b-3c4d-5e6f ');

		$this->assertTrue($result['found']);
		$this->assertSame('CERT-1A2B-3C4D-5E6F', $result['code']);
		$this->assertNotNull($result['certificate']);
		$this->assertSame('Fernanda Costa', $result['certificate']->get_student_name_snapshot());
	}

	/**
	 * Test valid formatted code that does not exist returns found false without error.
	 *
	 * @return void
	 */
	public function test_returns_not_found_for_non_existent_code(): void
	{
		$result = $this->use_case->execute('CERT-0000-0000-0000');

		$this->assertFalse($result['found']);
		$this->assertSame('CERT-0000-0000-0000', $result['code']);
		$this->assertNull($result['certificate']);
	}

	/**
	 * Test malformed validation code throws ValidationException.
	 *
	 * @return void
	 */
	public function test_throws_validation_exception_for_invalid_code_format(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Validation failed');

		$this->use_case->execute('not-a-valid-code');
	}
}
