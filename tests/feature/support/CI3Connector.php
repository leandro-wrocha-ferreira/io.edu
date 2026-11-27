<?php

namespace tests\feature\support;

use tests\feature\support\Exception\CI3ExitException;
use tests\feature\support\Exception\CI3Show404Exception;
use tests\feature\support\Exception\CI3ShowErrorException;

/**
 * In-process HTTP request connector for CodeIgniter 3 Feature Tests.
 */
class CI3Connector
{
	/** @var array Active session data */
	protected array $session = [];

	/** @var array Active cookie pairs */
	protected array $cookies = [];

	/**
	 * Set in-memory session.
	 *
	 * @param array $session
	 * @return self
	 */
	public function setSession(array $session): self
	{
		$this->session = $session;
		return $this;
	}

	/**
	 * Get in-memory session.
	 *
	 * @return array
	 */
	public function getSession(): array
	{
		return $this->session;
	}

	/**
	 * Execute an HTTP request through CodeIgniter 3.
	 *
	 * @param string $method HTTP method (GET, POST, etc.)
	 * @param string $uri Relative or absolute URI
	 * @param array $parameters GET/POST parameters
	 * @param array $headers Custom HTTP headers
	 * @return ResponseAssertion
	 */
	public function request(string $method, string $uri, array $parameters = [], array $headers = []): ResponseAssertion
	{
		// 0. Reset CI3 State before request
		CI3State::reset();
		CI3State::callResetHandlers();

		if (!isset($_SERVER['REMOTE_ADDR'])) {
			$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		}

		if (session_status() === PHP_SESSION_ACTIVE) {
			session_write_close();
			if (function_exists('session_abort')) {
				@session_abort();
			}
		}

		// 1. Setup Environment and Superglobals
		$this->setupEnvironment($method, $uri, $parameters, $headers);
		CI3State::$session_data = $this->session;

		$cwd_backup = getcwd();
		if (defined('FCPATH') && is_dir(FCPATH)) {
			chdir(FCPATH);
		}

		$status_code = 200;
		$content = '';

		$initial_ob_level = ob_get_level();
		ob_start();

		try {
			CI3Bootstrap::run();
			$content = ob_get_clean();
			if (CI3State::$last_status_code !== null) {
				$status_code = CI3State::$last_status_code;
			}
		} catch (CI3Show404Exception $exception) {
			$status_code = 404;
			$content = ob_get_clean();
		} catch (CI3ShowErrorException $exception) {
			$status_code = $exception->getCode() ?: 500;
			$content = "[CI3 ERROR] " . $exception->getMessage() . "\n" . ob_get_clean();
		} catch (CI3ExitException $exception) {
			$status_code = $exception->getCode() ?: 200;
			$content = ob_get_clean();

			$temp_headers = $this->extractHeaders(false);
			if (isset($temp_headers['Location'])) {
				$status_code = 302;
			}
		} catch (\Throwable $exception) {
			$status_code = 500;
			$content = "[ERROR] Exception: " . $exception->getMessage() . "\n" . $exception->getTraceAsString() . "\n";
		} finally {
			while (ob_get_level() > $initial_ob_level) {
				$buffered = ob_get_clean();
				if (!$content && $buffered) {
					$content = $buffered;
				}
			}
			chdir($cwd_backup);
		}

		// 2. Synchronize Session
		$this->syncSession();

		// Explicitly close session before completing request to persist cleanly
		if (session_status() === PHP_SESSION_ACTIVE) {
			session_write_close();
			if (function_exists('session_abort')) {
				@session_abort();
			}
		}

		// 3. Extract Headers
		$response_headers = $this->extractHeaders(true);

		// If Location header is present and status is not redirect, ensure 302
		if (isset($response_headers['Location']) && !in_array($status_code, [301, 302, 303, 307, 308], true)) {
			$status_code = 302;
		}

		return new ResponseAssertion($status_code, $content ?: '', $response_headers, $this->session);
	}

	/**
	 * Configure superglobals for simulated request.
	 *
	 * @param string $method
	 * @param string $uri
	 * @param array $parameters
	 * @param array $headers
	 * @return void
	 */
	protected function setupEnvironment(string $method, string $uri, array $parameters, array $headers): void
	{
		$_GET = [];
		$_POST = [];
		$_SERVER = [];
		$_COOKIE = [];
		$_FILES = [];
		$_SESSION = $this->session;

		$parsed_uri = parse_url($uri);
		$path = '/' . ltrim($parsed_uri['path'] ?? '/', '/');

		$_SERVER['REQUEST_METHOD'] = strtoupper($method);
		$_SERVER['REQUEST_URI'] = $path . (isset($parsed_uri['query']) ? '?' . $parsed_uri['query'] : '');
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		$_SERVER['SCRIPT_FILENAME'] = FCPATH . 'index.php';
		$_SERVER['PHP_SELF'] = '/index.php';
		$_SERVER['HTTP_HOST'] = 'localhost:8080';
		$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
		$_SERVER['PATH_INFO'] = $path;
		$_SERVER['REQUEST_TIME'] = time();
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		$_SERVER['SERVER_ADDR'] = '127.0.0.1';
		$_SERVER['SERVER_NAME'] = 'localhost';
		$_SERVER['SERVER_PORT'] = '8080';

		if (strtoupper($method) === 'GET') {
			if (isset($parsed_uri['query'])) {
				parse_str($parsed_uri['query'], $query_params);
				$_GET = array_merge($query_params, $parameters);
			} else {
				$_GET = $parameters;
			}
		} else {
			$_POST = $parameters;
			if (isset($parsed_uri['query'])) {
				parse_str($parsed_uri['query'], $_GET);
			}
		}

		// Inject HTTP Headers
		foreach ($headers as $key => $val) {
			$normalized = strtoupper(str_replace('-', '_', $key));
			$server_key = (strpos($normalized, 'HTTP_') === 0 || in_array($normalized, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true))
				? $normalized
				: 'HTTP_' . $normalized;
			$_SERVER[$server_key] = $val;
		}

		if (!isset($_SERVER['HTTP_ACCEPT'])) {
			$_SERVER['HTTP_ACCEPT'] = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
		}
	}

	/**
	 * Synchronize session from CodeIgniter back to connector.
	 *
	 * @return void
	 */
	protected function syncSession(): void
	{
		if (isset($_SESSION) && is_array($_SESSION)) {
			$this->session = $_SESSION;
			return;
		}

		if (function_exists('get_instance')) {
			$CI =& get_instance();
			if ($CI && isset($CI->session) && method_exists($CI->session, 'all_userdata')) {
				$this->session = (array) $CI->session->all_userdata();
				return;
			}
		}
	}

	/**
	 * Extract HTTP headers from PHP and CI_Output replacer.
	 *
	 * @param bool $clear
	 * @return array
	 */
	protected function extractHeaders(bool $clear = true): array
	{
		$headers = [];

		if (function_exists('headers_list')) {
			foreach (headers_list() as $header_line) {
				$parts = explode(':', $header_line, 2);
				if (count($parts) === 2) {
					$headers[trim($parts[0])] = trim($parts[1]);
				}
			}
		}

		if (function_exists('header_remove')) {
			@header_remove();
		}

		if (class_exists('CI_Output', false)) {
			foreach (\CI_Output::$buffered_headers as $buffered) {
				$parts = explode(':', $buffered[0], 2);
				if (count($parts) === 2) {
					$headers[trim($parts[0])] = trim($parts[1]);
				}
			}

			if ($clear) {
				\CI_Output::$buffered_headers = [];
			}
		}

		return $headers;
	}
}
