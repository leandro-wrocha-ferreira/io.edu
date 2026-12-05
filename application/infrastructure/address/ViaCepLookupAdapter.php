<?php

namespace app\infrastructure\address;

use app\domain\address\ports\PostalCodeLookupPortInterface;

/**
 * Infrastructure adapter querying the public ViaCEP API.
 */
final class ViaCepLookupAdapter implements PostalCodeLookupPortInterface
{
	private const BASE_URL = 'https://viacep.com.br/ws/';
	private int $timeout_seconds;

	/**
	 * Constructor.
	 *
	 * @param int $timeout_seconds cURL request timeout in seconds
	 */
	public function __construct(int $timeout_seconds = 5)
	{
		$this->timeout_seconds = max(1, $timeout_seconds);
	}

	/**
	 * {@inheritDoc}
	 */
	public function lookup(string $postal_code): ?array
	{
		$digits = preg_replace('/\D+/', '', $postal_code) ?? '';
		if (strlen($digits) !== 8) {
			return null;
		}

		$handle = curl_init(self::BASE_URL . $digits . '/json/');
		if ($handle === false) {
			return null;
		}

		curl_setopt_array($handle, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT => $this->timeout_seconds,
			CURLOPT_CONNECTTIMEOUT => $this->timeout_seconds,
			CURLOPT_HTTPHEADER => ['Accept: application/json'],
		]);

		$body = curl_exec($handle);
		$http_code = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
		curl_close($handle);

		if ($body === false || $http_code !== 200) {
			return null;
		}

		$decoded = json_decode((string) $body, true);
		if (!is_array($decoded) || !empty($decoded['erro'])) {
			return null;
		}

		return [
			'street' => !empty($decoded['logradouro']) ? (string) $decoded['logradouro'] : null,
			'neighborhood' => !empty($decoded['bairro']) ? (string) $decoded['bairro'] : null,
			'city' => !empty($decoded['localidade']) ? (string) $decoded['localidade'] : null,
			'state' => !empty($decoded['uf']) ? strtoupper((string) $decoded['uf']) : null,
		];
	}
}
