<?php

namespace app\domain\queue\constants;

/**
 * Constants representing allowed queue priority levels.
 */
final class QueuePriority
{
	public const HIGH = 'high';
	public const DEFAULT = 'default';
	public const LOW = 'low';

	public const ALL = [
		self::HIGH,
		self::DEFAULT,
		self::LOW,
	];

	/**
	 * Check whether a given queue name is a valid system queue priority.
	 *
	 * @param string $queue_name Queue name to validate
	 * @return bool
	 */
	public static function is_valid(string $queue_name): bool
	{
		return in_array(strtolower(trim($queue_name)), self::ALL, true);
	}
}
