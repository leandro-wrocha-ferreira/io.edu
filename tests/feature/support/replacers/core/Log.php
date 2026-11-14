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
 * @since	Version 1.0.0
 * @filesource
 */


use tests\feature\support\CI3State;

/**
 * Logging Class (REPLACER)
 *
 * This class captures logs in CI3State::$logs instead of writing to disk.
 */
class CI_Log {

	protected $_log_path;
	protected $_file_permissions = 0644;
	protected $_threshold = 1;
	protected $_date_fmt = 'Y-m-d H:i:s';
	protected $_levels = array('ERROR' => 1, 'DEBUG' => 2, 'INFO' => 3, 'ALL' => 4);

	protected $_enabled = TRUE;

	public function __construct()
	{
		$config =& get_config();

		$this->_log_path = ($config['log_path'] !== '') ? $config['log_path'] : APPPATH.'logs/';
		$this->_file_permissions = ($config['log_file_permissions'] !== 0) ? $config['log_file_permissions'] : 0644;

		if (is_numeric($config['log_threshold']))
		{
			$this->_threshold = (int) $config['log_threshold'];
		}
		elseif (is_array($config['log_threshold']))
		{
			$this->_threshold = 0;
			$this->_threshold_array = array_flip($config['log_threshold']);
		}

		if ($config['log_date_format'] !== '')
        {
            $this->_date_fmt = $config['log_date_format'];
        }

        // REPLACER: In testing environments, we usually want to capture EVERYTHING for debugging tests
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'testing') {
            $this->_threshold = 4; // Capture ALL
        }
    }

	public function write_log($level, $msg)
	{
		$level = strtoupper($level);

		if ($this->_enabled === FALSE OR ! isset($this->_levels[$level]) OR ($this->_levels[$level] > $this->_threshold)
			&& ! isset($this->_threshold_array[$this->_levels[$level]])
		)
		{
			return FALSE;
		}

		$date = date($this->_date_fmt);
        $uri = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : 'CLI');
		$log_entry = "$level ($uri) - $date --> $msg";

		// REPLACER: Store in CI3State instead of writing to file
		if (class_exists('tests\feature\support\CI3State')) {
			\tests\feature\support\CI3State::$logs[] = $log_entry;
		}

		return TRUE;
	}

}
