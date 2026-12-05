<?php

namespace tests\unit\mocks\services;

use app\domain\certificate\ports\PdfGeneratorInterface;

/**
 * Shared mock PDF generator for unit and feature tests.
 */
class MockPdfGenerator implements PdfGeneratorInterface
{
	/** @var string|null */
	public ?string $last_html = null;

	/** @var int */
	public int $call_count = 0;

	/** @var string */
	public string $fake_pdf_binary = "%PDF-1.4\n%MockCertificatePDF\n%%EOF";

	/**
	 * {@inheritDoc}
	 */
	public function generate_landscape_a4(string $html): string
	{
		$this->last_html = $html;
		$this->call_count++;

		return $this->fake_pdf_binary;
	}
}
