<?php

/**
 * Deterministic Feature Test Route Coverage Verifier.
 *
 * Dynamically loads application/config/routes.php and verifies that 100% of defined
 * routes have corresponding section-based Feature Tests in tests/feature/.
 *
 * It uses target decomposition (controller + method) and naming conventions:
 *   Target: 'admin/users/create'       -> tests/feature/admin/users/CreateFeatureTest.php
 *   Target: 'admin/users/update/$1'    -> tests/feature/admin/users/UpdateFeatureTest.php
 *   Target: 'admin/storage/initiate_*' -> tests/feature/admin/storage/InitiateMultipartFeatureTest.php
 *   Target: 'auth/login'               -> tests/feature/auth/LoginFeatureTest.php
 *
 * Usage:
 *   php .agents/scripts/verify-feature-tests.php
 *
 * Exit Codes:
 *   0 - All routes have corresponding feature test coverage.
 *   1 - One or more routes are missing feature test coverage.
 */

declare(strict_types=1);

$project_root = dirname(__DIR__, 2);
$routes_file = $project_root . '/application/config/routes.php';
$tests_dir = $project_root . '/tests/feature';

if (!file_exists($routes_file)) {
	fwrite(STDERR, "Error: routes.php not found at: {$routes_file}\n");
	exit(1);
}

if (!is_dir($tests_dir)) {
	fwrite(STDERR, "Error: tests/feature directory not found at: {$tests_dir}\n");
	exit(1);
}

if (!defined('BASEPATH')) {
	define('BASEPATH', $project_root . '/system/');
}

// 1. Dynamically load routes
$route = [];
require $routes_file;

// Remove CI3 reserved routes
unset($route['default_controller'], $route['404_override'], $route['translate_uri_dashes']);

// Method aliases to accommodate standard naming conventions
$action_aliases = [
	'index' => ['List', 'Index', 'Home'],
	'ajax_data' => ['List', 'Data'],
	'edit' => ['Update', 'Edit'],
	'update' => ['Update', 'Edit'],
	'create' => ['Create', 'Save', 'Form'],
	'save' => ['Save', 'Create'],
];

echo "====================================================\n";
echo " Deterministic Feature Test Route Coverage Verifier\n";
echo "====================================================\n\n";

$missing_routes = [];
$total_routes = count($route);
$covered_routes = 0;

foreach ($route as $uri_pattern => $target) {
	$uri_key = trim((string) $uri_pattern, '/');

	// Clean target from parameter placeholders (e.g. 'admin/users/update/$1' -> 'admin/users/update')
	$clean_target = preg_replace('/(\/\$[0-9]+)+$/', '', (string) $target);
	$parts = explode('/', $clean_target);
	$method = array_pop($parts);
	$section = implode('/', $parts);

	// Public catalog routes in controller 'courses' are organized under 'public/courses'
	$possible_sections = ($section === 'courses') ? ['public/courses', 'courses'] : [$section];

	// Derive PascalCase action name from snake_case method (e.g. initiate_multipart -> InitiateMultipart)
	$pascal_method = str_replace(' ', '', ucwords(str_replace('_', ' ', $method)));
	$candidate_actions = array_unique(array_merge([$pascal_method], $action_aliases[$method] ?? []));

	$found_file = null;
	$full_test_path = '';

	// 1. Search by section and action naming convention
	foreach ($possible_sections as $sec) {
		foreach ($candidate_actions as $action) {
			$relative_path = "tests/feature/{$sec}/{$action}FeatureTest.php";
			$candidate_full_path = $project_root . '/' . $relative_path;

			if (file_exists($candidate_full_path)) {
				$found_file = $relative_path;
				$full_test_path = $candidate_full_path;
				break 2;
			}
		}
	}

	// 2. If not found by direct convention, scan section directory for any test calling this URI
	if ($found_file === null) {
		foreach ($possible_sections as $sec) {
			$sec_dir = $tests_dir . '/' . $sec;
			if (is_dir($sec_dir)) {
				$files = glob($sec_dir . '/*FeatureTest.php') ?: [];
				$clean_uri_search = preg_replace('/\([^)]+\)/', '', $uri_key);
				$clean_uri_search = trim($clean_uri_search, '/');

				foreach ($files as $file_path) {
					$content = (string) file_get_contents($file_path);
					if (str_contains($content, $clean_uri_search)) {
						$found_file = substr($file_path, strlen($project_root) + 1);
						$full_test_path = $file_path;
						break 2;
					}
				}
			}
		}
	}

	if ($found_file === null) {
		$expected_hint = sprintf("tests/feature/%s/%sFeatureTest.php", $possible_sections[0], $pascal_method);
		$missing_routes[] = [
			'route' => $uri_key,
			'target' => $target,
			'expected' => $expected_hint,
		];
		echo sprintf(" [MISSING]  %-45s => %s (Expected: %s)\n", $uri_key, $target, $expected_hint);
		continue;
	}

	// Validate that the discovered test file contains actual test methods
	$test_content = (string) file_get_contents($full_test_path);
	if (!preg_match('/public\s+function\s+test_[a-zA-Z0-9_]+\s*\(/', $test_content)) {
		$missing_routes[] = [
			'route' => $uri_key,
			'target' => $target,
			'expected' => "Test file {$found_file} has no test_* methods.",
		];
		echo sprintf(" [EMPTY]    %-45s => %s (No test methods in %s)\n", $uri_key, $target, $found_file);
		continue;
	}

	$covered_routes++;
	echo sprintf(" [OK]       %-45s => %s\n", $uri_key, $found_file);
}

echo "\n----------------------------------------------------\n";
echo sprintf("Summary: %d / %d Routes have dedicated Feature Tests.\n", $covered_routes, $total_routes);
echo "----------------------------------------------------\n";

if (!empty($missing_routes)) {
	echo "\nFAILED: The following routes are missing feature test coverage:\n";
	foreach ($missing_routes as $missing) {
		echo "  - Route: '{$missing['route']}' => Target: '{$missing['target']}'\n";
		echo "    Expected: {$missing['expected']}\n";
	}
	echo "\nPlease create the missing feature test file following the section/<Action>FeatureTest convention.\n\n";
	exit(1);
}

echo "\nSUCCESS: 100% of defined routes have corresponding Feature Tests!\n\n";
exit(0);
