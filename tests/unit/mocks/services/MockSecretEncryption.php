<?php

namespace tests\unit\mocks\services;

use app\domain\identity\services\SecretEncryptionInterface;

/**
 * Shared mock secret encryption adapter for unit tests.
 */
class MockSecretEncryption implements SecretEncryptionInterface
{
	private const PREFIX = 'mock-enc:';

	/**
	 * {@inheritDoc}
	 */
	public function encrypt(string $plaintext): string
	{
		return self::PREFIX . base64_encode($plaintext);
	}

	/**
	 * {@inheritDoc}
	 */
	public function decrypt(string $payload): string
	{
		if (str_starts_with($payload, self::PREFIX)) {
			$decoded = base64_decode(substr($payload, strlen(self::PREFIX)), true);
			return $decoded !== false ? $decoded : '';
		}

		return $payload;
	}
}
