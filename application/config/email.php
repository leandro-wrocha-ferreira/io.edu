<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$config['protocol'] = getenv('MAIL_PROTOCOL') ?: 'smtp';
$config['smtp_host'] = getenv('MAIL_HOST') ?: 'localhost';
$config['smtp_port'] = (int) (getenv('MAIL_PORT') ?: 1025);
$config['smtp_user'] = getenv('MAIL_USER') ?: '';
$config['smtp_pass'] = getenv('MAIL_PASS') ?: '';
$config['smtp_crypto'] = getenv('MAIL_CRYPTO') ?: '';
$config['mailtype'] = 'html';
$config['charset'] = 'utf-8';
$config['wordwrap'] = TRUE;
$config['newline'] = "\r\n";
$config['crlf'] = "\r\n";
$config['mail_from_address'] = getenv('MAIL_FROM_ADDRESS') ?: 'no-reply@ioedu.local';
$config['mail_from_name'] = getenv('MAIL_FROM_NAME') ?: 'IO.EDU';
