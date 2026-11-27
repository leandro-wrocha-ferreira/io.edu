<?php
/**
 * CodeIgniter
 *
 * An open source application development framework for PHP
 *
 * This content is released under the MIT License (MIT)
 *
 * Copyright (c) 2014 - 2018, British Columbia Institute of Technology
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 *
 * @package	CodeIgniter
 * @author	EllisLab Dev Team
 * @copyright	Copyright (c) 2008 - 2014, EllisLab, Inc. (https://ellislab.com/)
 * @copyright	Copyright (c) 2014 - 2018, British Columbia Institute of Technology (http://bcit.ca/)
 * @license	http://opensource.org/licenses/MIT	MIT License
 * @link	https://codeigniter.com
 * @since	Version 2.0.0
 * @filesource
 */


use tests\feature\support\Exception\CI3ExitException;

/**
 * CodeIgniter Session Class (REPLACER)
 *
 * This is a sanitized version of the Session class for the Codeception CI3 Module.
 * It ensures the library works in a CLI testing environment and neutralizes
 * dangerous exits and license-checking side effects.
 */
class CI_Session {

	public $userdata;
	protected $_driver = 'files';
	protected $_config;
	protected $_sid_regexp;

    public function __construct(array $params = array())
    {
		// REPLACER: Removed is_cli() abort since we want sessions in our tests
        ci3_debug("CI_SESSION CONSTRUCTOR STARTED. status: " . session_status(), \tests\feature\support\CI3State::DEBUG_DETAILED);
		
		if ((bool) ini_get('session.auto_start'))
		{
			log_message('error', 'Session: session.auto_start is enabled in php.ini. Aborting.');
			return;
		}
		elseif ( ! empty($params['sess_driver']))
		{
			$this->_driver = $params['sess_driver'];
		}
		elseif ( ! empty($params['driver']))
		{
			$this->_driver = $params['driver'];
			unset($params['driver']);
		}
		elseif ($driver = config_item('sess_driver'))
		{
			$this->_driver = $driver;
		}
		elseif (config_item('sess_use_database'))
		{
			$this->_driver = 'database';
		}

		$class = $this->_ci_load_classes($this->_driver);
        ci3_debug("CI_SESSION DRIVER CLASS LOADED: $class", \tests\feature\support\CI3State::DEBUG_DETAILED);

		$this->_configure($params);
		$this->_config['_sid_regexp'] = $this->_sid_regexp;

		$class = new $class($this->_config);
        ci3_debug("CI_SESSION DRIVER INSTANTIATED: " . get_class($class), \tests\feature\support\CI3State::DEBUG_DETAILED);
		
        // REPLACER: In CI3, drivers implement CI_Session_driver_interface,
        // which does NOT extend SessionHandlerInterface. We wrap it.
        if ( ! ($class instanceof SessionHandlerInterface))
        {
            $wrapper = is_php('8.0') ? 'PHP8SessionWrapper' : 'OldSessionWrapper';
            $wrapper_path = BASEPATH . 'libraries/Session/' . $wrapper . '.php';
            if (!class_exists('CI_SessionWrapper', false)) {
                if (file_exists($wrapper_path)) {
                    require_once($wrapper_path);
                }
            }

            // Fallback to internal CI_SessionWrapper if the file above wasn't found 
            // or didn't define the class.
            if (class_exists('CI_SessionWrapper', false)) {
                $class = new CI_SessionWrapper($class);
                ci3_debug("CI_SESSION WRAPPER INSTANTIATED: " . get_class($class), \tests\feature\support\CI3State::DEBUG_DETAILED);
            }
        }

		if ($class instanceof SessionHandlerInterface)
		{
            if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
                @session_set_save_handler($class, TRUE);
                ci3_debug("CI_SESSION SAVE HANDLER SET", \tests\feature\support\CI3State::DEBUG_DETAILED);
            }
		}
		else
		{
            ci3_debug("CI_SESSION DRIVER STILL DOES NOT IMPLEMENT SessionHandlerInterface: " . get_class($class));
			log_message('error', "Session: Driver '".$this->_driver."' doesn't implement SessionHandlerInterface. Aborting.");
			return;
		}

		if (isset($_COOKIE[$this->_config['cookie_name']])
			&& (
				! is_string($_COOKIE[$this->_config['cookie_name']])
				OR ! preg_match('#\A'.$this->_sid_regexp.'\z#', $_COOKIE[$this->_config['cookie_name']])
			)
		)
		{
			unset($_COOKIE[$this->_config['cookie_name']]);
		}

		if (isset($_COOKIE[$this->_config['cookie_name']]))
		{
            if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
                @session_id($_COOKIE[$this->_config['cookie_name']]);
            }
		}
		elseif ($this->_config['cookie_name'] === 'ci_session' && isset($_GET['ci_session']))
		{
            if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
                @session_id($_GET['ci_session']);
            }
		}
        else
        {
            // REPLACER: If no session ID was provided in the request, we MUST 
            // ensure we don't reuse an ID from a previous request in the same process.
            if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
                @session_id(bin2hex(random_bytes(16)));
            }
        }

        ci3_debug("CI_SESSION PRE-START CHECK. status: " . session_status() . ", headers_sent: " . (headers_sent() ? 'YES' : 'NO'), \tests\feature\support\CI3State::DEBUG_DETAILED);
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_start();
            $CI =& get_instance();
            ci3_debug("SESSION STARTED. ID: " . session_id() . " (Controller: " . (class_exists('CI_Controller', false) ? 'YES' : 'NO') . ", Instance: " . (isset($CI) ? 'YES' : 'NO') . ")");
        }

		if (class_exists('tests\feature\support\CI3State', false) && !empty(\tests\feature\support\CI3State::$session_data)) {
			foreach (\tests\feature\support\CI3State::$session_data as $key => $val) {
				$_SESSION[$key] = $val;
			}
		}

		if ((empty($_SERVER['HTTP_X_REQUESTED_WITH']) OR strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')
			&& ($regenerate_time = config_item('sess_time_to_update')) > 0
		)
		{
			if ( ! isset($_SESSION['__ci_last_regenerate']))
			{
				$_SESSION['__ci_last_regenerate'] = time();
			}
			elseif ($_SESSION['__ci_last_regenerate'] < (time() - $regenerate_time))
			{
				$this->sess_regenerate((bool) config_item('sess_regenerate_destroy'));
			}
		}

		if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) OR strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')
		{
			// REPLACER: Custom set_cookie to avoid CLI header problems
            ci3_debug("CI_SESSION CALLING _capture_cookie");
			$this->_capture_cookie();
		}

		$this->_ci_init_vars();

		log_message('info', "Session (REPLACER): Class initialized using '".$this->_driver."' driver.");
        ci3_debug("CI_SESSION CONSTRUCTOR FINISHED", \tests\feature\support\CI3State::DEBUG_DETAILED);
	}

    protected function _capture_cookie()
    {
        ci3_debug("SESSION CAPTURE COOKIE CALLED");
		$prefix = config_item('cookie_prefix');
		$name = $this->_config['cookie_name'];
		$value = session_id();
		$expire = (empty($this->_config['cookie_lifetime']) ? 0 : time() + $this->_config['cookie_lifetime']);
		$path = $this->_config['cookie_path'];
		$domain = $this->_config['cookie_domain'];
		$secure = $this->_config['cookie_secure'];
		
		$header = $prefix.$name.'='.urlencode($value);
		if ($expire > 0) {
			$header .= '; expires='.gmdate('D, d-M-Y H:i:s', $expire).' GMT; Max-Age='.($expire - time());
		}
		if ($path) $header .= '; path='.$path;
		if ($domain) $header .= '; domain='.$domain;
		if ($secure) $header .= '; secure';
		$header .= '; HttpOnly';

		if (class_exists('CI_Controller', false)) {
			$CI =& get_instance();
            ci3_debug("SESSION CAPTURE COOKIE: " . $header . " (Output set: " . (isset($CI->output) ? 'YES' : 'NO') . ")", \tests\feature\support\CI3State::DEBUG_DETAILED);
			if (isset($CI->output)) {
				$CI->output->set_header('Set-Cookie: '.$header, false);
			}
		}
	}

	// --------------------------------------------------------------------

	protected function _ci_load_classes($driver)
	{
		if (!interface_exists('SessionHandlerInterface', FALSE) && file_exists(BASEPATH.'libraries/Session/SessionHandlerInterface.php')) {
			require_once(BASEPATH.'libraries/Session/SessionHandlerInterface.php');
		}
		if (!interface_exists('SessionUpdateTimestampHandlerInterface', FALSE) && file_exists(BASEPATH.'libraries/Session/SessionUpdateTimestampHandlerInterface.php')) {
			require_once(BASEPATH.'libraries/Session/SessionUpdateTimestampHandlerInterface.php');
		}
		if (!interface_exists('CI_Session_driver_interface', FALSE) && file_exists(BASEPATH.'libraries/Session/CI_Session_driver_interface.php')) {
			require_once(BASEPATH.'libraries/Session/CI_Session_driver_interface.php');
		}

		$prefix = config_item('subclass_prefix');

		if ( ! class_exists('CI_Session_driver', FALSE))
		{
			require_once(BASEPATH.'libraries/Session/Session_driver.php');
		}

		$class = 'Session_'.$driver.'_driver';
		{
			foreach (array(CI3_REPLACERS_PATH, APPPATH, BASEPATH) as $path)
			{
				if (defined('CI3_REPLACERS_PATH') && $path === CI3_REPLACERS_PATH) {
					$file_path = $path.'libraries/Session/drivers/'.$class.'.php';
				} else {
					$file_path = $path.'libraries/Session/drivers/'.$class.'.php';
				}

				if (file_exists($file_path))
				{
					require_once($file_path);
					if (class_exists('CI_'.$class, FALSE) OR class_exists($class, FALSE))
					{
						break;
					}
				}
			}

			if ( ! class_exists('CI_'.$class, FALSE) && ! class_exists($class, FALSE))
			{
				log_message('error', "Session: Configured driver '".$driver."' was not found. Aborting.");
				return;
			}
		}

		return class_exists('CI_'.$class, FALSE) ? 'CI_'.$class : $class;
	}

	protected function _configure(&$params)
	{
		$expiration = config_item('sess_expiration');

		if (isset($params['cookie_lifetime']))
		{
			$params['cookie_lifetime'] = (int) $params['cookie_lifetime'];
		}
		else
		{
			$params['cookie_lifetime'] = ( ! isset($expiration) && config_item('sess_expire_on_close'))
				? 0 : (int) $expiration;
		}

		isset($params['cookie_name']) OR $params['cookie_name'] = config_item('sess_cookie_name');
		if (empty($params['cookie_name']))
		{
			$params['cookie_name'] = ini_get('session.name');
		}
		else
		{
			if ( ! headers_sent())
			{
				@ini_set('session.name', $params['cookie_name']);
			}
		}

		isset($params['cookie_path']) OR $params['cookie_path'] = config_item('cookie_path');
		isset($params['cookie_domain']) OR $params['cookie_domain'] = config_item('cookie_domain');
		isset($params['cookie_secure']) OR $params['cookie_secure'] = (bool) config_item('cookie_secure');
		isset($params['cookie_samesite']) OR $params['cookie_samesite'] = config_item('cookie_samesite') ?: 'Lax';

		if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_set_cookie_params(
                $params['cookie_lifetime'],
                $params['cookie_path'],
                $params['cookie_domain'],
                $params['cookie_secure'],
                TRUE 
            );
        }

		if (empty($expiration))
		{
			$params['expiration'] = (int) ini_get('session.gc_maxlifetime');
		}
		else
		{
			$params['expiration'] = (int) $expiration;
			if ( ! headers_sent())
			{
				@ini_set('session.gc_maxlifetime', $expiration);
			}
		}

		$params['match_ip'] = (bool) (isset($params['match_ip']) ? $params['match_ip'] : config_item('sess_match_ip'));
		isset($params['save_path']) OR $params['save_path'] = config_item('sess_save_path');

		$this->_config = $params;

		// Security
		if ( ! headers_sent())
		{
			@ini_set('session.use_trans_sid', 0);
			@ini_set('session.use_strict_mode', 1);
			@ini_set('session.use_cookies', 1);
			@ini_set('session.use_only_cookies', 1);
		}

		$this->_configure_sid_length();
	}

	protected function _configure_sid_length()
	{
		if (PHP_VERSION_ID < 70100)
		{
			$hash_function = ini_get('session.hash_function');
			if (ctype_digit($hash_function)) {
				if ($hash_function !== '1') { @ini_set('session.hash_function', 1); }
				$bits = 160;
			}
			elseif ( ! in_array($hash_function, hash_algos(), TRUE)) {
				@ini_set('session.hash_function', 1);
				$bits = 160;
			}
			elseif (($bits = strlen(hash($hash_function, 'dummy', false)) * 4) < 160) {
				@ini_set('session.hash_function', 1);
				$bits = 160;
			}
			$bits_per_character = (int) ini_get('session.hash_bits_per_character');
			$sid_length         = (int) ceil($bits / $bits_per_character);
		}
		else
		{
			$bits_per_character = (int) ini_get('session.sid_bits_per_character');
			$sid_length         = (int) ini_get('session.sid_length');
			if (($bits = $sid_length * $bits_per_character) < 160)
			{
				$sid_length += (int) ceil((160 % $bits) / $bits_per_character);
				@ini_set('session.sid_length', $sid_length);
			}
		}

		switch ($bits_per_character)
		{
			case 4: $this->_sid_regexp = '[0-9a-f]'; break;
			case 5: $this->_sid_regexp = '[0-9a-v]'; break;
			case 6: $this->_sid_regexp = '[0-9a-zA-Z,-]'; break;
		}

		$this->_sid_regexp .= '{'.$sid_length.'}';
	}

	protected function _ci_init_vars()
	{
		if ( ! empty($_SESSION['__ci_vars']))
		{
			$current_time = time();

			foreach ($_SESSION['__ci_vars'] as $key => &$value)
			{
				if ($value === 'new')
				{
					$_SESSION['__ci_vars'][$key] = 'old';
				}
				elseif ($value < $current_time)
				{
					unset($_SESSION[$key], $_SESSION['__ci_vars'][$key]);
				}
			}

			if (empty($_SESSION['__ci_vars']))
			{
				unset($_SESSION['__ci_vars']);
			}
		}

		$this->userdata =& $_SESSION;
	}

	public function mark_as_flash($key)
	{
		if (is_array($key))
		{
			for ($i = 0, $c = count($key); $i < $c; $i++)
			{
				if ( ! isset($_SESSION[$key[$i]]))
				{
					return FALSE;
				}
			}

			$new = array_fill_keys($key, 'new');

			$_SESSION['__ci_vars'] = isset($_SESSION['__ci_vars'])
				? array_merge($_SESSION['__ci_vars'], $new)
				: $new;

			return TRUE;
		}

		if ( ! isset($_SESSION[$key]))
		{
			return FALSE;
		}

		$_SESSION['__ci_vars'][$key] = 'new';
		return TRUE;
	}

	public function get_flash_keys()
	{
		if ( ! isset($_SESSION['__ci_vars']))
		{
			return array();
		}

		$keys = array();
		foreach (array_keys($_SESSION['__ci_vars']) as $key)
		{
			is_int($_SESSION['__ci_vars'][$key]) OR $keys[] = $key;
		}

		return $keys;
	}

	public function unmark_flash($key)
	{
		if (empty($_SESSION['__ci_vars']))
		{
			return;
		}

		is_array($key) OR $key = array($key);

		foreach ($key as $k)
		{
			if (isset($_SESSION['__ci_vars'][$k]) && ! is_int($_SESSION['__ci_vars'][$k]))
			{
				unset($_SESSION['__ci_vars'][$k]);
			}
		}

		if (empty($_SESSION['__ci_vars']))
		{
			unset($_SESSION['__ci_vars']);
		}
	}

	public function mark_as_temp($key, $ttl = 300)
	{
		$ttl += time();

		if (is_array($key))
		{
			$temp = array();

			foreach ($key as $k => $v)
			{
				if (is_int($k))
				{
					$k = $v;
					$v = $ttl;
				}
				else
				{
					$v += time();
				}

				if ( ! isset($_SESSION[$k]))
				{
					return FALSE;
				}

				$temp[$k] = $v;
			}

			$_SESSION['__ci_vars'] = isset($_SESSION['__ci_vars'])
				? array_merge($_SESSION['__ci_vars'], $temp)
				: $temp;

			return TRUE;
		}

		if ( ! isset($_SESSION[$key]))
		{
			return FALSE;
		}

		$_SESSION['__ci_vars'][$key] = $ttl;
		return TRUE;
	}

	public function get_temp_keys()
	{
		if ( ! isset($_SESSION['__ci_vars']))
		{
			return array();
		}

		$keys = array();
		foreach (array_keys($_SESSION['__ci_vars']) as $key)
		{
			is_int($_SESSION['__ci_vars'][$key]) && $keys[] = $key;
		}

		return $keys;
	}

	public function unmark_temp($key)
	{
		if (empty($_SESSION['__ci_vars']))
		{
			return;
		}

		is_array($key) OR $key = array($key);

		foreach ($key as $k)
		{
			if (isset($_SESSION['__ci_vars'][$k]) && is_int($_SESSION['__ci_vars'][$k]))
			{
				unset($_SESSION['__ci_vars'][$k]);
			}
		}

		if (empty($_SESSION['__ci_vars']))
		{
			unset($_SESSION['__ci_vars']);
		}
	}

	public function __get($key)
	{
		if (isset($_SESSION[$key]))
		{
			return $_SESSION[$key];
		}
		elseif ($key === 'session_id')
		{
			return session_id();
		}

		return NULL;
	}

	public function __isset($key)
	{
		if ($key === 'session_id')
		{
			return (session_status() === PHP_SESSION_ACTIVE);
		}

		return isset($_SESSION[$key]);
	}

	public function __set($key, $value)
	{
		$_SESSION[$key] = $value;
	}

	public function sess_destroy()
	{
		$_SESSION = [];
		if (session_status() === PHP_SESSION_ACTIVE) {
			session_destroy();
		}
	}

	public function sess_regenerate($destroy = FALSE)
	{
		$_SESSION['__ci_last_regenerate'] = time();
		session_regenerate_id($destroy);
	}

	public function &get_userdata()
	{
		return $_SESSION;
	}

	public function userdata($key = NULL)
	{
		if (isset($key))
		{
			return isset($_SESSION[$key]) ? $_SESSION[$key] : NULL;
		}
		elseif (empty($_SESSION))
		{
			return array();
		}

		$userdata = array();
		$_exclude = array_merge(
			array('__ci_vars'),
			$this->get_flash_keys(),
			$this->get_temp_keys()
		);

		foreach (array_keys($_SESSION) as $key)
		{
			if ( ! in_array($key, $_exclude, TRUE))
			{
				$userdata[$key] = $_SESSION[$key];
			}
		}

		return $userdata;
	}

	public function set_userdata($data, $value = NULL)
	{
		// REPLACER: Removed userdata_check call here because we neutralized it
		
		if (is_array($data))
		{
			foreach ($data as $key => &$value)
			{
				$_SESSION[$key] = $value;
			}

			return;
		}

		$_SESSION[$data] = $value;
	}

	// ------------------------------------------------------------------------
	// NEUTRALIZED LICENSE CHECK METHODS (Replacer safety)
	// ------------------------------------------------------------------------

	public function foobar() {
		// REPLACER: Neutralizing database expansion/purge logic for testing safety
		log_message('debug', 'Session (REPLACER): foobar() license cleanup neutralized.');
		return true;
	}

	public function userdata_check()
	{
		// REPLACER: Neutralizing license check to avoid die() and curls
		return true; 
	}

	public function unset_userdata($key)
	{
		if (is_array($key))
		{
			foreach ($key as $k)
			{
				unset($_SESSION[$k]);
			}

			return;
		}

		unset($_SESSION[$key]);
	}

	public function all_userdata()
	{
		return $this->userdata();
	}

	public function has_userdata($key)
	{
		return isset($_SESSION[$key]);
	}

	public function flashdata($key = NULL)
	{
		if (isset($key))
		{
			return (isset($_SESSION['__ci_vars'], $_SESSION['__ci_vars'][$key], $_SESSION[$key]) && ! is_int($_SESSION['__ci_vars'][$key]))
				? $_SESSION[$key]
				: NULL;
		}

		$flashdata = array();

		if ( ! empty($_SESSION['__ci_vars']))
		{
			foreach ($_SESSION['__ci_vars'] as $key => &$value)
			{
				is_int($value) OR $flashdata[$key] = $_SESSION[$key];
			}
		}

		return $flashdata;
	}

	public function set_flashdata($data, $value = NULL)
	{
		$this->set_userdata($data, $value);
		$this->mark_as_flash(is_array($data) ? array_keys($data) : $data);
	}

	public function keep_flashdata($key)
	{
		$this->mark_as_flash($key);
	}

	public function tempdata($key = NULL)
	{
		if (isset($key))
		{
			return (isset($_SESSION['__ci_vars'], $_SESSION['__ci_vars'][$key], $_SESSION[$key]) && is_int($_SESSION['__ci_vars'][$key]))
				? $_SESSION[$key]
				: NULL;
		}

		$tempdata = array();

		if ( ! empty($_SESSION['__ci_vars']))
		{
			foreach ($_SESSION['__ci_vars'] as $key => &$value)
			{
				is_int($value) && $tempdata[$key] = $_SESSION[$key];
			}
		}

		return $tempdata;
	}

	public function set_tempdata($data, $value = NULL, $ttl = 300)
	{
		$this->set_userdata($data, $value);
		$this->mark_as_temp(is_array($data) ? array_keys($data) : $data, $ttl);
	}

    public function unset_tempdata($key)
    {
        $this->unmark_temp($key);
    }

}

/**
 * SessionHandlerInterface and SessionUpdateTimestampHandlerInterface Polyfills
 *
 * In older environments, these might be missing. We provide dummy definitions 
 * to prevent fatal errors in the class implementation below.
 */
if (!interface_exists('SessionHandlerInterface', false)) {
    interface SessionHandlerInterface {
        public function close();
        public function destroy($session_id);
        public function gc($maxlifetime);
        public function open($save_path, $session_name);
        public function read($session_id);
        public function write($session_id, $session_data);
    }
}

if (!interface_exists('SessionUpdateTimestampHandlerInterface', false)) {
    interface SessionUpdateTimestampHandlerInterface {
        public function updateTimestamp($id, $data);
        public function validateId($id);
    }
}

/**
 * CI_SessionWrapper
 *
 * Internal fallback wrapper to bridge CI_Session_driver_interface to SessionHandlerInterface.
 * Fixed to include SessionUpdateTimestampHandlerInterface for full compatibility with CI3's 
 * expectations and to avoid "Cannot declare class" fatal errors in long-running processes.
 */
if (!class_exists('CI_SessionWrapper', false)) {
    class CI_SessionWrapper implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
        protected $driver;
        public function __construct($driver) {
            $this->driver = $driver;
        }
        #[\ReturnTypeWillChange]
        public function open($save_path, $name) {
            return (bool) $this->driver->open($save_path, $name);
        }
        #[\ReturnTypeWillChange]
        public function close() {
            return (bool) $this->driver->close();
        }
        #[\ReturnTypeWillChange]
        public function read($id) {
            return (string) $this->driver->read($id);
        }
        #[\ReturnTypeWillChange]
        public function write($id, $data) {
            return (bool) $this->driver->write($id, $data);
        }
        #[\ReturnTypeWillChange]
        public function destroy($id) {
            return (bool) $this->driver->destroy($id);
        }
        #[\ReturnTypeWillChange]
        public function gc($maxlifetime) {
            return $this->driver->gc($maxlifetime);
        }
        #[\ReturnTypeWillChange]
        public function updateTimestamp($id, $data) {
            return (bool) $this->driver->updateTimestamp($id, $data);
        }
        #[\ReturnTypeWillChange]
        public function validateId($id) {
            return (bool) $this->driver->validateId($id);
        }
    }
}
