<?php

namespace app\domain\identity\services;

/**
 * Contract for symmetric encryption and decryption of authentication secrets.
 */
interface SecretEncryptionInterface
{
	/**
	 * Encrypt a sensitive plaintext secret into an encoded ciphertext payload.
	 *
	 * @param string $plaintext Raw plaintext secret
	 * @return string Encoded ciphertext payload
	 */
	public function encrypt(string $plaintext): string;

	/**
	 * Decrypt an encoded ciphertext payload back into plaintext.
	 *
	 * @param string $payload Encoded ciphertext payload
	 * @return string Decrypted plaintext secret
	 */
	public function decrypt(string $payload): string;
}
