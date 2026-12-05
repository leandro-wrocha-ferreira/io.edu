<?php

namespace app\infrastructure\queue\jobs;

use app\domain\exceptions\ValidationException;
use app\domain\identity\ports\MailerInterface;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\EmailMessage;
use app\domain\queue\JobHandlerInterface;
use app\domain\queue\value_objects\JobPayload;

/**
 * Asynchronous job handler for sending transactional emails via MailerInterface.
 */
class SendTransactionalEmailJob implements JobHandlerInterface
{
	private MailerInterface $mailer;

	/**
	 * Constructor.
	 *
	 * @param MailerInterface $mailer Transactional mailer adapter
	 */
	public function __construct(MailerInterface $mailer)
	{
		$this->mailer = $mailer;
	}

	/**
	 * Execute transactional email delivery from queued payload.
	 *
	 * @param JobPayload $payload Serialized email payload
	 * @return void
	 * @throws ValidationException When payload fields are missing or invalid
	 */
	public function handle(JobPayload $payload): void
	{
		$to_email = trim((string) $payload->get('to_email', ''));
		$to_name = (string) $payload->get('to_name', '');
		$subject = trim((string) $payload->get('subject', ''));
		$html_body = (string) $payload->get('html_body', '');
		$text_body = (string) $payload->get('text_body', '');

		if ($to_email === '' || $subject === '' || (trim($html_body) === '' && trim($text_body) === '')) {
			throw new ValidationException('Invalid job payload');
		}

		try {
			$email_vo = new Email($to_email);
		} catch (\InvalidArgumentException $exception) {
			throw new ValidationException('Invalid job payload');
		}

		$message = new EmailMessage(
			$email_vo,
			$to_name,
			$subject,
			$html_body,
			$text_body
		);

		$this->mailer->send($message);
	}
}
