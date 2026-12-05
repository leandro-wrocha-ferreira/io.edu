<?php

namespace app\infrastructure\mail;

use app\domain\identity\ports\MailerInterface;
use app\domain\identity\value_objects\EmailMessage;
use app\domain\queue\QueueInterface;
use app\domain\queue\value_objects\QueueName;
use app\infrastructure\queue\jobs\SendTransactionalEmailJob;

/**
 * Mailer adapter that enqueues transactional emails on the high-priority queue.
 */
class QueuedMailerAdapter implements MailerInterface
{
	private QueueInterface $queue;

	/**
	 * Constructor.
	 *
	 * @param QueueInterface $queue Asynchronous queue dispatcher
	 */
	public function __construct(QueueInterface $queue)
	{
		$this->queue = $queue;
	}

	/**
	 * Enqueue a transactional email message for asynchronous delivery.
	 *
	 * @param EmailMessage $message Email message payload
	 * @return void
	 */
	public function send(EmailMessage $message): void
	{
		$this->queue->dispatch(
			SendTransactionalEmailJob::class,
			[
				'to_email' => (string) $message->get_to_email(),
				'to_name' => $message->get_to_name(),
				'subject' => $message->get_subject(),
				'html_body' => $message->get_html_body(),
				'text_body' => $message->get_text_body(),
			],
			QueueName::high(),
			5
		);
	}
}
