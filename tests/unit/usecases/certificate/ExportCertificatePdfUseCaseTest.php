<?php

namespace tests\unit\usecases\certificate;

use app\domain\certificate\Certificate;
use app\domain\certificate\value_objects\ValidationCode;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\usecases\certificate\ExportCertificatePdfUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCertificateRepository;
use tests\unit\mocks\services\MockPdfGenerator;

/**
 * Unit tests for ExportCertificatePdfUseCase.
 */
class ExportCertificatePdfUseCaseTest extends TestCase
{
	private MockCertificateRepository $certificate_repository;
	private MockPdfGenerator $pdf_generator;
	private ExportCertificatePdfUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->certificate_repository = new MockCertificateRepository();
		$this->pdf_generator = new MockPdfGenerator();
		$this->use_case = new ExportCertificatePdfUseCase(
			$this->certificate_repository,
			$this->pdf_generator
		);
	}

	/**
	 * Test exporting certificate PDF succeeds unconditionally for the owner regardless of future enrollment changes.
	 *
	 * @return void
	 */
	public function test_exports_pdf_successfully_for_owner_without_checking_enrollment_or_payment(): void
	{
		$certificate = $this->certificate_repository->save(Certificate::create(
			42,
			7,
			99,
			new ValidationCode('CERT-11AA-22BB-33CC'),
			'Mariana Oliveira',
			'Design Systems no Frontend',
			24,
			'io.edu',
			new DateTime('2026-11-20 18:00:00')
		));

		$result = $this->use_case->execute((int) $certificate->get_id(), 42, false);

		$this->assertSame($this->pdf_generator->fake_pdf_binary, $result['pdf_binary']);
		$this->assertSame('certificado-CERT-11AA-22BB-33CC.pdf', $result['filename']);
		$this->assertSame(1, $this->pdf_generator->call_count);
		$this->assertStringContainsString('Mariana Oliveira', (string) $this->pdf_generator->last_html);
		$this->assertStringContainsString('Design Systems no Frontend', (string) $this->pdf_generator->last_html);
		$this->assertStringContainsString('CERT-11AA-22BB-33CC', (string) $this->pdf_generator->last_html);
	}

	/**
	 * Test admin can export any student certificate PDF.
	 *
	 * @return void
	 */
	public function test_admin_can_export_another_users_certificate(): void
	{
		$certificate = $this->certificate_repository->save(Certificate::create(
			42,
			7,
			99,
			new ValidationCode('CERT-99AA-88BB-77CC'),
			'Mariana Oliveira',
			'Curso Avançado',
			null,
			'io.edu',
			new DateTime('2026-11-20 18:00:00')
		));

		$result = $this->use_case->execute((int) $certificate->get_id(), 1, true);

		$this->assertSame('certificado-CERT-99AA-88BB-77CC.pdf', $result['filename']);
	}

	/**
	 * Test non-existent certificate throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_throws_not_found_when_certificate_missing(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Certificate not found');

		$this->use_case->execute(99999, 42, false);
	}

	/**
	 * Test exporting another student's certificate as non-admin throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_when_user_does_not_own_certificate(): void
	{
		$certificate = $this->certificate_repository->save(Certificate::create(
			42,
			7,
			99,
			new ValidationCode('CERT-55AA-66BB-77CC'),
			'Mariana Oliveira',
			'Curso Privado',
			12,
			'io.edu',
			new DateTime('2026-11-20 18:00:00')
		));

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('You do not have permission to access this certificate');

		$this->use_case->execute((int) $certificate->get_id(), 100, false);
	}
}
