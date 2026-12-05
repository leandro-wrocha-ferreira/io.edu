<?php

namespace app\domain\queue\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Immutable Value Object representing a JSON-serializable job payload.
 */
final class JobPayload
{
	/** @var array<string, mixed> */
	private array $data;

	private string $encoded;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Associative payload data
	 * @throws ValidationException When payload cannot be serialized to valid JSON
	 */
	public function __construct(array $data)
	{
		try {
			$encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
		} catch (\JsonException $exception) {
			throw new ValidationException("Invalid job payload", [], $exception);
		}

		$this->data = $data;
		$this->encoded = $encoded;
	}

	/**
	 * Reconstruct a JobPayload instance from a JSON string.
	 *
	 * @param string $json Raw JSON string
	 * @return self
	 * @throws ValidationException When JSON is malformed or does not decode to an array
	 */
	public static function from_json(string $json): self
	{
		try {
			$decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
		} catch (\JsonException $exception) {
			throw new ValidationException("Invalid job payload", [], $exception);
		}

		if (!is_array($decoded)) {
			throw new ValidationException("Invalid job payload");
		}

		return new self($decoded);
	}

	/**
	 * Retrieve a value from the payload by key, with an optional default fallback.
	 *
	 * @param string $key Payload key
	 * @param mixed $default Default value if key is absent
	 * @return mixed
	 */
	public function get(string $key, mixed $default = null): mixed
	{
		if (array_key_exists($key, $this->data)) {
			return $this->data[$key];
		}

		return $default;
	}

	/**
	 * Check whether a key exists in the payload.
	 *
	 * @param string $key Payload key
	 * @return bool
	 */
	public function has(string $key): bool
	{
		return array_key_exists($key, $this->data);
	}

	/**
	 * Return the underlying payload array.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array
	{
		return $this->data;
	}

	/**
	 * Return the JSON string representation of the payload.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->encoded;
	}
}
