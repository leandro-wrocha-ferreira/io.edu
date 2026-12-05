<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\certificate\ports\PdfGeneratorInterface;
use app\infrastructure\pdf\PdfGeneratorAdapter;

/**
 * PDF Library for CodeIgniter 3.
 *
 * Implements PdfGeneratorInterface and delegates HTML-to-PDF rendering to PdfGeneratorAdapter.
 */
class Pdf_library implements PdfGeneratorInterface
{
	/**
	 * Underlying PDF generator implementation.
	 *
	 * @var PdfGeneratorInterface
	 */
	private PdfGeneratorInterface $driver;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $config Optional adapter configuration
	 */
	public function __construct(array $config = [])
	{
		$base_url = isset($config['base_url']) ? (string) $config['base_url'] : null;
		$timeout_seconds = isset($config['timeout_seconds']) ? (int) $config['timeout_seconds'] : 30;
		$this->driver = new PdfGeneratorAdapter($base_url, $timeout_seconds);
	}

	/**
	 * Render an HTML document as an A4 landscape PDF binary.
	 *
	 * @param string $html Rendered HTML document string
	 * @return string Raw PDF binary bytes
	 */
	public function generate_landscape_a4(string $html): string
	{
		return $this->driver->generate_landscape_a4($html);
	}
}
