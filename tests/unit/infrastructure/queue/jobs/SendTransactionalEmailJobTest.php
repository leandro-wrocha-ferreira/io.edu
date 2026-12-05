<?php

namespace tests\unit\infrastructure\queue\jobs;

use app\domain\exceptions\ValidationException;
use app\domain\queue\value_objects\JobPayload;
use app\infrastructure\queue\jobs\SendTransactionalEmailJob;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockMailer;

/**
 * Unit tests for SendTransactionalEmailJob.
 */
class SendTransactionalEmailJobTest extends TestCase
{
	private MockMailer $mailer;
	private SendTransactionalEmailJob $job;

	/**
	 * Set up test dependencies before each test.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->mailer = new MockMailer();
		$this->job = new SendTransactionalEmailJob($this->mailer);
	}

	/**
	 * Test handling a valid transactional email job payload sends the email.
	 *
	 * @return void
	 */
	public function test_handle_valid_payload_sends_email(): void
	{
		$payload = new JobPayload([
			'to_email' => 'student@example.com',
			'to_name' => 'Student Name',
			'subject' => 'Confirme seu e-mail',
			'html_body' => '<p>Link de confirmação</p>',
			'text_body' => 'Link de confirmação',
		]);

		$this->job->handle($payload);

		$this->assertCount(1, $this->mailer->sent_messages);
		$message = $this->mailer->sent_messages[0];
		$this->assertEquals('student@example.com', (string) $message->get_to_email());
		$this->assertEquals('Student Name', $message->get_to_name());
		$this->assertEquals('Confirme seu e-mail', $message->get_subject());
	}

	/**
	 * Test handling payload with missing recipient email throws ValidationException.
	 *
	 * @return void
	 */
	public function test_handle_missing_to_email_throws_validation_exception(): void
	{
		$payload = new JobPayload([
			'to_email' => '',
			'subject' => 'Assunto',
			'html_body' => '<p>Corpo</p>',
		]);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid job payload');

		$this->job->handle($payload);
	}

	/**
	 * Test handling payload with invalid recipient email throws ValidationException.
	 *
	 * @return void
	 */
	public function test_handle_invalid_to_email_throws_validation_exception(): void
	{
		$payload = new JobPayload([
			'to_email' => 'not-an-email',
			'subject' => 'Assunto',
			'html_body' => '<p>Corpo</p>',
		]);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid job payload');

		$this->job->handle($payload);
	}
}
