<?php

namespace app\domain\queue\value_objects;

use app\domain\exceptions\ValidationException;
use app\domain\queue\constants\QueuePriority;

/**
 * Immutable Value Object representing a validated queue name.
 */
final class QueueName
{
	private string $value;

	/**
	 * Constructor.
	 *
	 * @param string $name Queue name ('high', 'default', or 'low')
	 * @throws ValidationException When queue name is invalid
	 */
	public function __construct(string $name)
	{
		$normalized = strtolower(trim($name));
		if (!in_array($normalized, QueuePriority::ALL, true)) {
			throw new ValidationException("Invalid queue name");
		}

		$this->value = $normalized;
	}

	/**
	 * Create a high-priority queue name instance.
	 *
	 * @return self
	 */
	public static function high(): self
	{
		return new self(QueuePriority::HIGH);
	}

	/**
	 * Create a default-priority queue name instance.
	 *
	 * @return self
	 */
	public static function default(): self
	{
		return new self(QueuePriority::DEFAULT);
	}

	/**
	 * Create a low-priority queue name instance.
	 *
	 * @return self
	 */
	public static function low(): self
	{
		return new self(QueuePriority::LOW);
	}

	/**
	 * Return the string value of the queue name.
	 *
	 * @return string
	 */
	public function get_value(): string
	{
		return $this->value;
	}

	/**
	 * Check equality with another QueueName Value Object.
	 *
	 * @param QueueName $other Another queue name instance
	 * @return bool
	 */
	public function equals(QueueName $other): bool
	{
		return $this->value === $other->value;
	}

	/**
	 * Convert the queue name to string.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		return $this->value;
	}
}
