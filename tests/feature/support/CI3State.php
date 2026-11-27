<?php

namespace tests\feature\support;

/**
 * Shared state between Feature Tests and CodeIgniter 3 Replacers.
 */
class CI3State
{
	/** @var array */
	public static array $config_overrides = [];

	/** @var array */
	public static array $mocks = [];

	/** @var array */
	public static array $session_data = [];

	/** @var object|null */
	public static ?object $shared_db = null;

	/** @var array */
	public static array $logs = [];

	/** @var bool */
	public static bool $disable_hooks = false;

	/** @var \Throwable|null */
	public static ?\Throwable $last_exception = null;

	/** @var int|null */
	public static ?int $last_status_code = null;

	/** @var array<callable> */
	public static array $reset_handlers = [];

	const DEBUG_NONE = 0;
	const DEBUG_VERBOSE = 1;
	const DEBUG_DETAILED = 2;

	/**
	 * Reset the shared state.
	 *
	 * @return void
	 */
	public static function reset(): void
	{
		self::$logs = [];
		self::$session_data = [];
		self::$last_exception = null;
		self::$last_status_code = null;
		self::$disable_hooks = false;
	}

	/**
	 * Register a reset handler.
	 *
	 * @param callable $handler
	 * @return void
	 */
	public static function registerResetHandler(callable $handler): void
	{
		self::$reset_handlers[] = $handler;
	}

	/**
	 * Call all registered reset handlers.
	 *
	 * @return void
	 */
	public static function callResetHandlers(): void
	{
		foreach (self::$reset_handlers as $handler) {
			$handler();
		}
	}
}
