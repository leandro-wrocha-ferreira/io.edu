<?php

namespace app\infrastructure\mail;

use app\domain\identity\ports\MailerInterface;
use app\domain\identity\value_objects\EmailMessage;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Mailer adapter backed by CodeIgniter 3 CI_Email library.
 */
class Ci3MailerAdapter implements MailerInterface
{
	private LoggerInterface $logger;

	/**
	 * Constructor.
	 *
	 * @param LoggerInterface $logger PSR-3 logger
	 */
	public function __construct(LoggerInterface $logger)
	{
		$this->logger = $logger;
	}

	/**
	 * Send a transactional email message using CI3 email library.
	 *
	 * @param EmailMessage $message Email message payload
	 * @return void
	 * @throws RuntimeException When SMTP/transport delivery fails
	 */
	public function send(EmailMessage $message): void
	{
		$CI =& get_instance();
		$CI->config->load('email', true);
		$CI->load->library('email');

		$from_address = (string) ($CI->config->item('mail_from_address', 'email') ?: getenv('MAIL_FROM_ADDRESS') ?: 'no-reply@ioedu.local');
		$from_name = (string) ($CI->config->item('mail_from_name', 'email') ?: getenv('MAIL_FROM_NAME') ?: 'IO.EDU');

		$CI->email->clear(true);
		$CI->email->from($from_address, $from_name);
		$CI->email->to((string) $message->get_to_email());
		$CI->email->subject($message->get_subject());
		$CI->email->message($message->get_html_body());
		$CI->email->set_alt_message($message->get_text_body());

		if (!$CI->email->send(false)) {
			$this->logger->error('Failed to send transactional email', [
				'to_email' => (string) $message->get_to_email(),
				'subject' => $message->get_subject(),
			]);

			throw new RuntimeException('Failed to send transactional email');
		}
	}
}
