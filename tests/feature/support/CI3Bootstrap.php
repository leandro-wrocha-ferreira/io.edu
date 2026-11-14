<?php

namespace tests\feature\support;

/**
 * CI3Bootstrap - Dedicated Feature Test Entry Point.
 *
 * Replaces the role of index.php so every class and function can be
 * intercepted by replacers before any original CI3 code runs.
 */
class CI3Bootstrap
{
	/**
	 * Run one complete CI3 request cycle.
	 *
	 * @return void
	 */
	public static function run(): void
	{
		foreach (['BASEPATH', 'APPPATH', 'VIEWPATH', 'FCPATH', 'ENVIRONMENT', 'CI3_REPLACERS_PATH'] as $const) {
			if (!defined($const)) {
				throw new \RuntimeException("CI3Bootstrap::run() - constant '{$const}' is not defined.");
			}
		}

		// 1. Replacer Common.php (overrides load_class, redirect, show_404, etc.)
		require_once CI3_REPLACERS_PATH . 'core/Common.php';

		// 2. Original CI3 Common.php (backfills any remaining helpers)
		require_once BASEPATH . 'core/Common.php';

		// 3. Replacer CodeIgniter.php (runs full request cycle)
		require CI3_REPLACERS_PATH . 'core/CodeIgniter.php';
	}
}
