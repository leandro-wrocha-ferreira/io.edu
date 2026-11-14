<?php

/**
 * Bootstrap configuration for Unit Tests.
 *
 * Sets up base paths, Composer autoloading, and error reporting.
 * Completely decoupled from CodeIgniter core and database.
 */

defined('FCPATH') OR define('FCPATH', realpath(__DIR__ . '/..') . '/');
defined('BASEPATH') OR define('BASEPATH', FCPATH . 'system/');
defined('APPPATH') OR define('APPPATH', FCPATH . 'application/');
defined('VIEWPATH') OR define('VIEWPATH', APPPATH . 'views/');
defined('ENVIRONMENT') OR define('ENVIRONMENT', 'testing');

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);

require_once FCPATH . 'vendor/autoload.php';
