<?php

namespace app\domain\identity\ports;

use app\domain\identity\value_objects\EmailMessage;

/**
 * Output port for sending transactional email messages.
 */
interface MailerInterface
{
	/**
	 * Send a transactional email message.
	 *
	 * @param EmailMessage $message Email message payload
	 * @return void
	 */
	public function send(EmailMessage $message): void;
}
