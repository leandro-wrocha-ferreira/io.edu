<?php

namespace tests\unit\infrastructure\mail;

use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\EmailMessage;
use app\infrastructure\mail\QueuedMailerAdapter;
use app\infrastructure\queue\jobs\SendTransactionalEmailJob;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockQueue;

/**
 * Unit tests for QueuedMailerAdapter.
 */
class QueuedMailerAdapterTest extends TestCase
{
	/**
	 * Test sending an email dispatches SendTransactionalEmailJob to high queue with max_attempts 5.
	 *
	 * @return void
	 */
	public function test_send_dispatches_job_on_high_queue_with_five_max_attempts(): void
	{
		$mock_queue = new MockQueue();
		$adapter = new QueuedMailerAdapter($mock_queue);

		$message = new EmailMessage(
			new Email('aluno@example.com'),
			'Aluno Teste',
			'Confirme seu e-mail',
			'<p>Olá!</p>',
			'Olá!'
		);

		$adapter->send($message);

		$dispatched = $mock_queue->get_dispatched();
		$this->assertCount(1, $dispatched);
		$this->assertEquals(SendTransactionalEmailJob::class, $dispatched[0]['job_class']);
		$this->assertEquals('high', $dispatched[0]['queue']);
		$this->assertEquals(5, $dispatched[0]['max_attempts']);
		$this->assertEquals([
			'to_email' => 'aluno@example.com',
			'to_name' => 'Aluno Teste',
			'subject' => 'Confirme seu e-mail',
			'html_body' => '<p>Olá!</p>',
			'text_body' => 'Olá!',
		], $dispatched[0]['payload']);
	}
}
