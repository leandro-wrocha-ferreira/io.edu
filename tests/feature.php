<?php

/**
 * Bootstrap configuration for Feature Tests.
 *
 * Sets up testing constants, loads CI3 Replacers, ensures the test database
 * exists (creates it if missing), and runs pending migrations before tests execute.
 */

defined('FCPATH') OR define('FCPATH', realpath(__DIR__ . '/..') . '/');
defined('BASEPATH') OR define('BASEPATH', FCPATH . 'system/');
defined('APPPATH') OR define('APPPATH', FCPATH . 'application/');
defined('VIEWPATH') OR define('VIEWPATH', APPPATH . 'views/');
defined('ENVIRONMENT') OR define('ENVIRONMENT', 'testing');
defined('CI3_REPLACERS_PATH') OR define('CI3_REPLACERS_PATH', FCPATH . 'tests/feature/support/replacers/');

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);

require_once FCPATH . 'vendor/autoload.php';

require_once CI3_REPLACERS_PATH . 'core/Common.php';
require_once BASEPATH . 'core/Common.php';

// Ensure the test database exists and is migrated to the latest schema
if (!defined('FEATURE_TEST_DB_INITIALIZED')) {
	define('FEATURE_TEST_DB_INITIALIZED', true);

	$hostname = getenv('DB_HOSTNAME') ?: '127.0.0.1';
	$username = getenv('DB_USERNAME') ?: 'root';
	$password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
	$base_database = getenv('DB_DATABASE') ?: 'io-edu';
	$target_database = $base_database . '_test';
	$port = 3306;

	try {
		$pdo = new \PDO("mysql:host={$hostname};port={$port}", $username, $password);
		$pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

		// Check if target test database exists
		$stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
		$stmt->execute([$target_database]);
		$db_exists = $stmt->fetchColumn() !== false;

		if (!$db_exists) {
			$pdo->exec("CREATE DATABASE `{$target_database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
		}

		// Run pending migrations up to latest on testing environment
		$migration_output = [];
		$migration_return = 0;
		$command = 'CI_ENV=testing php ' . escapeshellarg(FCPATH . 'index.php') . ' migrations migrate 2>&1';
		exec($command, $migration_output, $migration_return);

		if ($migration_return !== 0) {
			throw new \RuntimeException(
				"Falha ao executar migrations no banco de testes:\n" . implode("\n", $migration_output)
			);
		}
	} catch (\Throwable $exception) {
		fwrite(STDERR, "\n[Feature Test Bootstrap Error] " . $exception->getMessage() . "\n");
		exit(1);
	}
}
