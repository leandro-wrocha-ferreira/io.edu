<?php

use tests\feature\support\Exception\CI3Show404Exception;
use tests\feature\support\Exception\CI3ShowErrorException;

/**
 * Exceptions Class (REPLACER for Feature Tests)
 *
 * Throws exceptions instead of exiting or printing HTML directly.
 */
class CI_Exceptions
{
	public $ob_level;
	public $levels = [
		E_ERROR             => 'Error',
		E_WARNING           => 'Warning',
		E_PARSE             => 'Parsing Error',
		E_NOTICE            => 'Notice',
		E_CORE_ERROR        => 'Core Error',
		E_CORE_WARNING      => 'Core Warning',
		E_COMPILE_ERROR     => 'Compile Error',
		E_COMPILE_WARNING   => 'Compile Warning',
		E_USER_ERROR        => 'User Error',
		E_USER_WARNING      => 'User Warning',
		E_USER_NOTICE       => 'User Notice',
		E_STRICT            => 'Runtime Notice'
	];

	public function __construct()
	{
		$this->ob_level = ob_get_level();
	}

	public function log_exception($severity, $message, $filepath, $line)
	{
		$severity = isset($this->levels[$severity]) ? $this->levels[$severity] : $severity;
		log_message('error', 'Severity: ' . $severity . ' --> ' . $message . ' ' . $filepath . ' ' . $line);
	}

	public function show_404($page = '', $log_error = TRUE)
	{
		if (is_cli()) {
			$heading = 'Not Found';
			$message = 'The controller/method pair you requested was not found.';
		} else {
			$heading = '404 Page Not Found';
			$message = 'The page you requested was not found.';
		}

		if ($log_error) {
			log_message('error', $heading . ': ' . $page);
		}

		throw new CI3Show404Exception($page);
	}

	public function show_error($heading, $message, $template = 'error_general', $status_code = 500)
	{
		$message_str = is_array($message) ? implode(' ', $message) : $message;
		log_message('error', $heading . ': ' . $message_str);
		throw new CI3ShowErrorException($heading . ': ' . $message_str, $status_code);
	}

	public function show_exception($exception)
	{
		$message = $exception->getMessage();
		log_message('error', 'Exception: ' . $message);
		throw new CI3ShowErrorException($message, $exception->getCode() ?: 500);
	}

	public function show_php_error($severity, $message, $filepath, $line)
	{
		$application_error = (is_int($severity) && ($severity & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR)));

		if ($application_error) {
			throw new CI3ShowErrorException("PHP Error [{$severity}]: {$message} in {$filepath} on line {$line}", 500);
		}

		$this->log_exception($severity, $message, $filepath, $line);
	}
}
