<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$active_group = 'default';
$query_builder = TRUE;

$hostname = getenv('DB_HOSTNAME');
$username = getenv('DB_USERNAME');
$password = getenv('DB_PASSWORD');
$database = getenv('DB_DATABASE');
$driver = getenv('DB_DRIVER');

if (empty($hostname) || empty($username) || empty($database))
{
	show_error('Variáveis de ambiente do banco de testes (DB_HOSTNAME, DB_USERNAME, DB_DATABASE) não foram encontradas.', 500);
}

$db['default'] = array(
	'dsn' => '',
	'hostname' => $hostname,
	'username' => $username,
	'password' => ($password !== false ? $password : ''),
	'database' => $database . '_test',
	'dbdriver' => ($driver ? $driver : 'mysqli'),
	'dbprefix' => '',
	'pconnect' => FALSE,
	'db_debug' => TRUE,
	'cache_on' => FALSE,
	'cachedir' => '',
	'char_set' => 'utf8mb4',
	'dbcollat' => 'utf8mb4_unicode_ci',
	'swap_pre' => '',
	'autoinit' => TRUE,
	'encrypt' => FALSE,
	'compress' => FALSE,
	'stricton' => FALSE,
	'failover' => array(),
	'save_queries' => TRUE
);
