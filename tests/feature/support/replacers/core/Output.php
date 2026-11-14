<?php

use tests\feature\support\Exception\CI3ExitException;

/**
 * Output Class (REPLACER for Feature Tests)
 *
 * Captures headers and output in memory without calling native header() or exit.
 */
class CI_Output
{
	public $final_output;
	public $cache_expiration = 0;
	public $headers = [];
	public $mimes = [];
	protected $mime_type = 'text/html';
	public $enable_profiler = FALSE;
	protected $_zlib_oc = FALSE;
	protected $_compress_output = FALSE;
	protected $_profiler_sections = [];
	public $parse_exec_vars = TRUE;
	protected static $func_overload;

	/** @var array Captured headers for testing */
	public static array $buffered_headers = [];

	public function __construct()
	{
		$this->_zlib_oc = (bool) ini_get('zlib.output_compression');
		$this->_compress_output = (
			$this->_zlib_oc === FALSE
			&& config_item('compress_output') === TRUE
			&& extension_loaded('zlib')
		);

		isset(self::$func_overload) OR self::$func_overload = (extension_loaded('mbstring') && ini_get('mbstring.func_overload'));
		$this->mimes =& get_mimes();

		self::$buffered_headers = [];

		log_message('info', 'Output Class (REPLACER) Initialized');
	}

	public function get_output()
	{
		return $this->final_output;
	}

	public function set_output($output)
	{
		$this->final_output = $output;
		return $this;
	}

	public function append_output($output)
	{
		$this->final_output .= $output;
		return $this;
	}

	public function set_header($header, $replace = TRUE)
	{
		if ($this->_zlib_oc && strncasecmp($header, 'content-length', 14) === 0) {
			return $this;
		}

		$this->headers[] = [$header, $replace];
		self::$buffered_headers[] = [$header, $replace];
		return $this;
	}

	public function get_content_type()
	{
		for ($i = 0, $c = count($this->headers); $i < $c; $i++) {
			if (sscanf($this->headers[$i][0], 'Content-Type: %[^;]', $content_type) === 1) {
				return $content_type;
			}
		}

		return 'text/html';
	}

	public function get_header($header)
	{
		$headers = $this->get_headers();

		if (empty($headers) || empty($header)) {
			return NULL;
		}

		for ($c = count($headers) - 1; $c > -1; $c--) {
			if (strncasecmp($header, $headers[$c], $l = self::strlen($header)) === 0) {
				return trim(self::substr($headers[$c], $l + 1));
			}
		}

		return NULL;
	}

	public function get_headers()
	{
		$flat = [];
		foreach ($this->headers as $h) {
			$flat[] = $h[0];
		}
		return $flat;
	}

	public function set_content_type($mime_type, $charset = NULL)
	{
		if (strpos($mime_type, '/') === FALSE) {
			$extension = ltrim($mime_type, '.');
			if (isset($this->mimes[$extension])) {
				$mime_type =& $this->mimes[$extension];
				if (is_array($mime_type)) {
					$mime_type = current($mime_type);
				}
			}
		}

		$this->mime_type = $mime_type;
		if (empty($charset)) {
			$charset = config_item('charset');
		}

		$header = 'Content-Type: ' . $mime_type . (empty($charset) ? '' : '; charset=' . $charset);
		$this->set_header($header, TRUE);
		return $this;
	}

	public function set_status_header($code = 200, $text = '')
	{
		set_status_header($code, $text);
		return $this;
	}

	public function enable_profiler($val = TRUE)
	{
		$this->enable_profiler = is_bool($val) ? $val : TRUE;
		return $this;
	}

	public function set_profiler_sections($sections)
	{
		if (isset($sections['query_toggle_count'])) {
			$this->_profiler_sections['query_toggle_count'] = (int) $sections['query_toggle_count'];
			unset($sections['query_toggle_count']);
		}

		foreach ($sections as $section => $enable) {
			$this->_profiler_sections[$section] = ($enable !== FALSE);
		}

		return $this;
	}

	public function _display($output = '')
	{
		$BM =& load_class('Benchmark', 'core');

		if (class_exists('CI_Controller', FALSE)) {
			$CI =& get_instance();
		}

		if ($output === '') {
			$output =& $this->final_output;
		}

		$elapsed = $BM->elapsed_time('total_execution_time_start', 'total_execution_time_end');

		if ($this->parse_exec_vars === TRUE) {
			$memory = round(memory_get_usage() / 1024 / 1024, 2) . 'MB';
			$output = str_replace(['{elapsed_time}', '{memory_usage}'], [$elapsed, $memory], $output);
		}

		if (isset($CI) && $this->enable_profiler === TRUE) {
			$CI->load->library('profiler');
			if (!empty($this->_profiler_sections)) {
				$CI->profiler->set_sections($this->_profiler_sections);
			}

			$output = preg_replace('|</body>.*?</html>|is', '', $output, -1, $count) . $CI->profiler->run();
			if ($count > 0) {
				$output .= '</body></html>';
			}
		}

		if (isset($CI) && method_exists($CI, '_output')) {
			$CI->_output($output);
		} else {
			echo $output;
		}

		log_message('info', 'Final output sent to internal buffer (REPLACER)');
	}

	public function redirect($uri = '', $method = 'auto', $code = NULL)
	{
		if (!preg_match('#^https?://#i', $uri)) {
			$uri = site_url($uri);
		}

		if ($method === 'refresh') {
			$this->set_header('Refresh:0;url=' . $uri);
		} else {
			if (empty($code)) {
				$code = (isset($_SERVER['SERVER_PROTOCOL'], $_SERVER['REQUEST_METHOD']) && $_SERVER['SERVER_PROTOCOL'] === 'HTTP/1.1')
					? ($_SERVER['REQUEST_METHOD'] !== 'GET' ? 303 : 307)
					: 302;
			}

			$this->set_status_header($code);
			$this->set_header('Location: ' . $uri, TRUE);
		}

		throw new CI3ExitException('Redirect to: ' . $uri, $code);
	}

	public function set_cache_header($last_modified, $expiration)
	{
		$max_age = $expiration - $_SERVER['REQUEST_TIME'];

		if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && $last_modified <= strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
			$this->set_status_header(304);
			throw new CI3ExitException('304 Not Modified', 304);
		}

		$this->set_header('Pragma: public');
		$this->set_header('Cache-Control: max-age=' . $max_age . ', public');
		$this->set_header('Expires: ' . gmdate('D, d M Y H:i:s', $expiration) . ' GMT');
		$this->set_header('Last-modified: ' . gmdate('D, d M Y H:i:s', $last_modified) . ' GMT');
	}

	public function cache($time) { $this->cache_expiration = $time; return $this; }
	public function _write_cache($output) { return; }
	public function _display_cache(&$cfg, &$uri) { return FALSE; }
	public function delete_cache($uri = '') { return TRUE; }

	public static function strlen($str) { return (self::$func_overload) ? mb_strlen($str, '8bit') : strlen($str); }
	public static function substr($str, $start, $length = NULL) {
		if (self::$func_overload) { return mb_substr($str, $start, $length, '8bit'); }
		return isset($length) ? substr($str, $start, $length) : substr($str, $start);
	}
}
