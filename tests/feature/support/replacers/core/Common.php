<?php

use tests\feature\support\CI3State;
use tests\feature\support\Exception\ApplicationException;
use tests\feature\support\Exception\CI3ExitException;
use tests\feature\support\Exception\CI3Show404Exception;
use tests\feature\support\Exception\CI3ShowErrorException;

/**
 * Common Functions Override for CodeIgniter 3 Feature Tests.
 *
 * This file is loaded BEFORE system/core/Common.php to bypass non-testable code.
 */
if (!function_exists('is_cli')) {
	function is_cli()
	{
		return false;
	}
}

if (!function_exists('show_error')) {
	function show_error($message, $status_code = 500, $heading = 'An Error Was Encountered')
	{
		throw new ApplicationException($message, $status_code, E_ERROR);
	}
}

if (!function_exists('show_404')) {
	function show_404($page = '', $log_error = TRUE)
	{
		throw new CI3Show404Exception("404 Page Not Found: " . $page, 404);
	}
}

if (!function_exists('load_class')) {
	function &load_class($class, $directory = 'libraries', $param = NULL, $reset = false)
	{
		static $_classes = [];

		if ($reset) {
			$_classes = [];
			$dummy = null;
			return $dummy;
		}

		if (isset($_classes[$class])) {
			return $_classes[$class];
		}

		if (class_exists(CI3State::class)) {
			foreach (CI3State::$mocks as $type => $mocks) {
				if (isset($mocks[strtolower($class)])) {
					$_classes[$class] = $mocks[strtolower($class)];
					return $_classes[$class];
				}
			}
		}

		$name = FALSE;

		foreach ([defined('CI3_REPLACERS_PATH') ? CI3_REPLACERS_PATH : '', APPPATH, BASEPATH] as $path) {
			if (empty($path)) continue;

			// Try 1: Direct file path
			$file = $path . $directory . '/' . $class . '.php';

			if (file_exists($file)) {
				$name = 'CI_' . $class;
				if (class_exists($name, FALSE) === FALSE) {
					require_once($file);
				}
				break;
			}

			// Try 2: Subdirectory with same name as class (e.g. Session/Session.php)
			$file = $path . $directory . '/' . $class . '/' . $class . '.php';

			if (file_exists($file)) {
				$name = 'CI_' . $class;
				if (class_exists($name, FALSE) === FALSE) {
					require_once($file);
				}
				break;
			}
		}

		$subclass_prefix = function_exists('config_item') ? config_item('subclass_prefix') : 'MY_';
		if (empty($subclass_prefix)) {
			$subclass_prefix = 'MY_';
		}

		if (file_exists(APPPATH . $directory . '/' . $subclass_prefix . $class . '.php')) {
			$name = $subclass_prefix . $class;
			if (class_exists($name, FALSE) === FALSE) {
				require_once(APPPATH . $directory . '/' . $name . '.php');
			}
		}

		if ($name === FALSE) {
			$bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
			$caller = isset($bt[1]) ? " (Called from: {$bt[1]['function']} in {$bt[1]['file']}:{$bt[1]['line']})" : '';
			$msg = "Unable to locate the specified class: {$class}.php{$caller}";
			set_status_header(503);
			log_message('error', $msg);
			throw new \RuntimeException($msg);
		}

		is_loaded($class);

		$_classes[$class] = isset($param)
			? new $name($param)
			: new $name();

		return $_classes[$class];
	}
}

if (!function_exists('is_loaded')) {
	function &is_loaded($class = '', $reset = false)
	{
		static $_is_loaded = [];

		if ($reset) {
			$_is_loaded = [];
			$dummy = null;
			return $dummy;
		}

		if ($class !== '') {
			$_is_loaded[strtolower($class)] = $class;
		}

		return $_is_loaded;
	}
}

if (!function_exists('_error_handler')) {
	function _error_handler($severity, $message, $filepath, $line)
	{
		if (($severity & error_reporting()) !== $severity) {
			return;
		}

		$is_fatal = ($severity & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR));

		if ($is_fatal) {
			throw new ApplicationException($message, 0, $severity, $filepath, $line);
		}

		$_error =& load_class('Exceptions', 'core');
		$_error->log_exception($severity, $message, $filepath, $line);
	}
}

if (!function_exists('_exception_handler')) {
	function _exception_handler($exception)
	{
		if ($exception instanceof CI3ExitException) {
			throw $exception;
		}

		if ($exception instanceof ApplicationException) {
			throw $exception;
		}

		throw new ApplicationException(
			$exception->getMessage(),
			$exception->getCode(),
			E_ERROR,
			$exception->getFile(),
			$exception->getLine(),
			$exception
		);
	}
}

if (!function_exists('get_config')) {
	function &get_config($replace = [], $reset = false)
	{
		static $config;

		if ($reset) {
			$config = [];
			$dummy = null;
			return $dummy;
		}

		if (empty($config)) {
			$file_path = APPPATH . 'config/config.php';
			$found = FALSE;
			if (file_exists($file_path)) {
				$found = TRUE;
				require($file_path);
			}

			if (file_exists($env_file_path = APPPATH . 'config/' . ENVIRONMENT . '/config.php')) {
				require($env_file_path);
			} elseif (!$found) {
				set_status_header(503);
				log_message('error', 'The configuration file does not exist.');
				throw new \RuntimeException('The configuration file does not exist.');
			}

			if (!isset($config) || !is_array($config)) {
				set_status_header(503);
				log_message('error', 'Your config file does not appear to be formatted correctly.');
				throw new \RuntimeException('Your config file does not appear to be formatted correctly.');
			}
		}

		if (class_exists(CI3State::class)) {
			$overrides = CI3State::$config_overrides;
			if (!empty($overrides)) {
				foreach ($overrides as $key => $val) {
					$config[$key] = $val;
				}
			}
		}

		foreach ($replace as $key => $val) {
			$config[$key] = $val;
		}

		return $config;
	}
}

if (!function_exists('get_instance')) {
	function &get_instance($reset = false)
	{
		static $instance;

		if ($reset) {
			if (class_exists('CI_Controller', false)) {
				$ref = new \ReflectionClass('CI_Controller');
				if ($ref->hasProperty('instance')) {
					$prop = $ref->getProperty('instance');
					$prop->setAccessible(true);
					$prop->setValue(null, null);
				}
			}
			$dummy = null;
			return $dummy;
		}

		if (class_exists('CI_Controller', false)) {
			$ci = \CI_Controller::get_instance();
			if ($ci !== null && isset($ci->load) && is_object($ci->load)) {
				return $ci;
			}
		}

		static $fallback = null;
		if ($fallback === null) {
			$fallback = new class {
				public $load;
				public function __construct()
				{
					$this->load = new class {
						public function get_package_paths()
						{
							return [APPPATH];
						}
					};
				}
			};
		}
		return $fallback;
	}
}

if (!function_exists('log_message')) {
	function log_message($level, $message)
	{
		static $_log;

		if ($_log === NULL) {
			$_log =& load_class('Log', 'core');
		}

		$_log->write_log($level, $message);
	}
}

if (!function_exists('config_item')) {
	function config_item($item)
	{
		static $_config;

		if (empty($_config)) {
			$config = &get_config();
			$_config[0] = &$config;
		}

		return isset($_config[0][$item]) ? $_config[0][$item] : NULL;
	}
}

if (!function_exists('set_status_header')) {
	function set_status_header($code = 200, $text = '')
	{
		$trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 4);
		$in_middleware_403 = false;
		foreach ($trace as $frame) {
			if (($frame['function'] ?? '') === '_render_403') {
				$in_middleware_403 = true;
				break;
			}
		}

		// Intercept Middleware::_render_403() before its native `exit;` terminates the PHPUnit process.
		if ($in_middleware_403) {
			if (class_exists(CI3State::class)) {
				CI3State::$last_status_code = 403;
			}
			include APPPATH . 'views/errors/html/error_403.php';
			throw new CI3ExitException("Forbidden 403", 403);
		}

		if (empty($code) || !is_numeric($code)) {
			show_error('Status codes must be numeric', 500);
		}

		is_int($code) || $code = (int) $code;

		if (class_exists(CI3State::class)) {
			CI3State::$last_status_code = (int) $code;
		}

		if (!headers_sent()) {
			http_response_code($code);
		}
	}
}

if (!function_exists('redirect')) {
	function redirect($uri = '', $method = 'auto', $code = NULL)
	{
		if (!preg_match('#^https?://#i', $uri) && function_exists('site_url')) {
			$uri = site_url($uri);
		}

		if (class_exists('CI_Output', false)) {
			$out =& load_class('Output', 'core');
			$out->set_header('Location: ' . $uri, TRUE);
			$out->set_status_header($code ?: 302);
		}

		log_message('debug', "Redirected to {$uri}");
		throw new CI3ExitException("Redirected to {$uri}", $code ?: 302);
	}
}

if (class_exists(CI3State::class) && !defined('CI3_COMMON_HANDLERS_REGISTERED')) {
	define('CI3_COMMON_HANDLERS_REGISTERED', true);

	CI3State::registerResetHandler(function () {
		if (function_exists('load_class')) load_class('', '', null, true);
	});
	CI3State::registerResetHandler(function () {
		if (function_exists('is_loaded')) is_loaded('', true);
	});
	CI3State::registerResetHandler(function () {
		if (function_exists('get_config')) get_config([], true);
	});
	CI3State::registerResetHandler(function () {
		if (function_exists('get_instance')) get_instance(true);
	});
	CI3State::registerResetHandler(function () {
		if (isset($GLOBALS['OUT']) && is_object($GLOBALS['OUT'])) {
			$GLOBALS['OUT']->final_output = '';
			$GLOBALS['OUT']->headers = [];
		}
	});
	CI3State::registerResetHandler(function () {
		$cores = ['URI', 'RTR', 'OUT', 'SEC', 'IN', 'LANG', 'CFG'];
		foreach ($cores as $core) {
			if (isset($GLOBALS[$core])) {
				$GLOBALS[$core] = null;
			}
		}
	});
}

if (!function_exists('ci3_debug')) {
	function ci3_debug($message, $level = 1)
	{
		// No-op for silent test execution
	}
}

if (!function_exists('codecept_debug')) {
	function codecept_debug($message)
	{
		// No-op for silent test execution
	}
}
