<?php

namespace tests\unit\mocks\ports;

use app\domain\identity\ports\MailerInterface;
use app\domain\identity\value_objects\EmailMessage;
use RuntimeException;

/**
 * In-memory mock mailer for unit tests.
 */
class MockMailer implements MailerInterface
{
	/** @var array<int, EmailMessage> */
	public array $sent_messages = [];

	public bool $should_fail = false;

	/**
	 * Record an email message in memory or simulate transport failure.
	 *
	 * @param EmailMessage $message Email message payload
	 * @return void
	 * @throws RuntimeException When configured to simulate failure
	 */
	public function send(EmailMessage $message): void
	{
		if ($this->should_fail) {
			throw new RuntimeException('Simulated SMTP failure');
		}

		$this->sent_messages[] = $message;
	}
}
