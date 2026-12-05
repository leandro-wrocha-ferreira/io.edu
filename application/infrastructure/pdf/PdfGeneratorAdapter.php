<?php

namespace app\infrastructure\pdf;

use app\domain\certificate\ports\PdfGeneratorInterface;
use app\domain\exceptions\AppException;
use app\domain\exceptions\ValidationException;

/**
 * Infrastructure adapter converting HTML documents to PDF via Gotenberg Chromium API.
 */
final class PdfGeneratorAdapter implements PdfGeneratorInterface
{
	private string $base_url;
	private int $timeout_seconds;

	/**
	 * Constructor.
	 *
	 * @param string|null $base_url Optional Gotenberg base URL override
	 * @param int $timeout_seconds HTTP cURL timeout in seconds
	 */
	public function __construct(?string $base_url = null, int $timeout_seconds = 30)
	{
		$env_url = getenv('GOTENBERG_URL');
		$resolved_url = $base_url ?? ($env_url !== false && $env_url !== '' ? $env_url : ($_ENV['GOTENBERG_URL'] ?? 'http://gotenberg:3000'));
		$this->base_url = rtrim((string) $resolved_url, '/');
		$this->timeout_seconds = max(1, $timeout_seconds);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws ValidationException When HTML input is empty
	 * @throws AppException When Gotenberg fails or is unreachable
	 */
	public function generate_landscape_a4(string $html): string
	{
		if (trim($html) === '') {
			throw new ValidationException("Certificate HTML content cannot be empty");
		}

		$endpoint = $this->base_url . '/forms/chromium/convert/html';
		$handle = curl_init($endpoint);
		if ($handle === false) {
			throw new AppException("Failed to initialize PDF generation request", 502);
		}

		$post_fields = [
			'files' => new \CURLStringFile($html, 'index.html', 'text/html'),
			'landscape' => 'true',
			'printBackground' => 'true',
			'preferCssPageSize' => 'true',
		];

		curl_setopt_array($handle, [
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $post_fields,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT => $this->timeout_seconds,
			CURLOPT_CONNECTTIMEOUT => min(10, $this->timeout_seconds),
			CURLOPT_HTTPHEADER => ['Accept: application/pdf'],
		]);

		$response = curl_exec($handle);
		$curl_error = curl_error($handle);
		$http_code = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
		curl_close($handle);

		if ($response === false || $curl_error !== '') {
			throw new AppException("PDF generation service is unavailable", 502);
		}

		if ($http_code < 200 || $http_code >= 300 || !is_string($response) || $response === '') {
			throw new AppException("PDF generation service returned an error", 502);
		}

		return $response;
	}
}
