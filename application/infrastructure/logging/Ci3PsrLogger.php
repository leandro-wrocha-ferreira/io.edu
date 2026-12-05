<?php

namespace app\infrastructure\logging;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * PSR-3 Logger adapter delegating log entries to CodeIgniter 3 log_message().
 */
final class Ci3PsrLogger extends AbstractLogger
{
	/**
	 * Log a message with an arbitrary level.
	 *
	 * @param mixed $level PSR-3 log level
	 * @param string|Stringable $message Log message
	 * @param array<string, mixed> $context Contextual data
	 * @return void
	 */
	public function log($level, string|Stringable $message, array $context = []): void
	{
		$ci_level = match ((string) $level) {
			'emergency', 'alert', 'critical', 'error' => 'error',
			'warning', 'notice', 'info' => 'info',
			default => 'debug',
		};

		$encoded_context = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
		if (function_exists('log_message')) {
			log_message($ci_level, (string) $message . $encoded_context);
		}
	}
}
