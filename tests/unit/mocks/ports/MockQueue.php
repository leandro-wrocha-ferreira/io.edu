<?php

namespace tests\unit\mocks\ports;

use app\domain\exceptions\ValidationException;
use app\domain\queue\QueueInterface;
use app\domain\queue\value_objects\QueueName;
use PHPUnit\Framework\Assert;

/**
 * Shared in-memory mock queue port for unit testing dispatched jobs.
 */
class MockQueue implements QueueInterface
{
	/**
	 * Dispatched job entries.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $dispatched = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function dispatch(
		string $job_class,
		array $payload,
		?QueueName $queue = null,
		int $max_attempts = 3
	): int
	{
		return $this->dispatch_delayed($job_class, $payload, 0, $queue, $max_attempts);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws ValidationException When delay seconds is negative
	 */
	public function dispatch_delayed(
		string $job_class,
		array $payload,
		int $delay_seconds,
		?QueueName $queue = null,
		int $max_attempts = 3
	): int
	{
		if ($delay_seconds < 0) {
			throw new ValidationException("Delay seconds must be zero or positive");
		}

		$job_id = $this->auto_increment++;
		$target_queue = $queue ?? QueueName::default();

		$this->dispatched[] = [
			'id' => $job_id,
			'job_class' => $job_class,
			'payload' => $payload,
			'delay_seconds' => $delay_seconds,
			'queue' => (string) $target_queue,
			'max_attempts' => $max_attempts,
		];

		return $job_id;
	}

	/**
	 * Return all dispatched job records captured in memory.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_dispatched(): array
	{
		return $this->dispatched;
	}

	/**
	 * Assert that at least one job matching the given class was dispatched.
	 *
	 * @param string $job_class Expected job class or identifier
	 * @param string|null $expected_queue Optional expected queue name
	 * @return void
	 */
	public function assert_dispatched(string $job_class, ?string $expected_queue = null): void
	{
		$matched = false;
		foreach ($this->dispatched as $entry) {
			if ($entry['job_class'] === $job_class) {
				if ($expected_queue === null || $entry['queue'] === $expected_queue) {
					$matched = true;
					break;
				}
			}
		}

		Assert::assertTrue($matched, "Expected job '{$job_class}' was not dispatched.");
	}

	/**
	 * Clear all recorded dispatched jobs.
	 *
	 * @return void
	 */
	public function clear(): void
	{
		$this->dispatched = [];
		$this->auto_increment = 1;
	}
}
