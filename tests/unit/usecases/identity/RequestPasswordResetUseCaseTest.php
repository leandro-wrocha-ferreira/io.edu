<?php

namespace tests\unit\usecases\identity;

use app\domain\identity\PasswordResetToken;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\RequestPasswordResetUseCase;
use DateTime;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockEmailTemplateRenderer;
use tests\unit\mocks\ports\MockMailer;
use tests\unit\mocks\repositories\MockPasswordResetTokenRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for RequestPasswordResetUseCase.
 */
class RequestPasswordResetUseCaseTest extends TestCase
{
	private MockUserRepository $user_repository;
	private MockPasswordResetTokenRepository $token_repository;
	private MockMailer $mailer;
	private MockEmailTemplateRenderer $template_renderer;
	private RequestPasswordResetUseCase $use_case;

	/**
	 * Set up test dependencies before each test.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->user_repository = new MockUserRepository();
		$this->token_repository = new MockPasswordResetTokenRepository();
		$this->mailer = new MockMailer();
		$this->template_renderer = new MockEmailTemplateRenderer();

		$this->use_case = new RequestPasswordResetUseCase(
			$this->user_repository,
			$this->token_repository,
			$this->mailer,
			$this->template_renderer,
			60
		);
	}

	/**
	 * Test requesting password reset for active user invalidates pending tokens, creates hash, and sends email.
	 *
	 * @return void
	 */
	public function test_request_reset_for_active_user_creates_token_and_sends_email(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria Silva', new Email('maria@example.com'), 'Secret123!')
		);
		$old_token = $this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', bin2hex(random_bytes(32))),
				(new DateTime())->modify('+60 minutes')
			)
		);

		$this->use_case->execute('maria@example.com', 'http://localhost:8080/redefinir-senha', 'IO.EDU');

		$this->assertTrue($old_token->is_used());

		$all_tokens = $this->token_repository->all();
		$this->assertCount(2, $all_tokens);

		$new_token = $all_tokens[1];
		$this->assertFalse($new_token->is_used());
		$this->assertEquals(64, strlen($new_token->get_token_hash()));

		$this->assertCount(1, $this->template_renderer->rendered_calls);
		$this->assertEquals('password_reset', $this->template_renderer->rendered_calls[0]['template']);
		$rendered_data = $this->template_renderer->rendered_calls[0]['data'];
		$this->assertEquals(60, $rendered_data['expiration_minutes']);
		$this->assertStringStartsWith('http://localhost:8080/redefinir-senha/', $rendered_data['reset_url']);

		$plain_token = str_replace('http://localhost:8080/redefinir-senha/', '', $rendered_data['reset_url']);
		$this->assertEquals(hash('sha256', $plain_token), $new_token->get_token_hash());

		$this->assertCount(1, $this->mailer->sent_messages);
		$this->assertEquals('maria@example.com', (string) $this->mailer->sent_messages[0]->get_to_email());
	}

	/**
	 * Test requesting password reset for non-existent email returns silently without sending email.
	 *
	 * @return void
	 */
	public function test_request_reset_for_non_existent_email_returns_silently(): void
	{
		$this->use_case->execute('unknown@example.com', 'http://localhost:8080/redefinir-senha');

		$this->assertCount(0, $this->token_repository->all());
		$this->assertCount(0, $this->mailer->sent_messages);
	}

	/**
	 * Test requesting password reset for inactive user returns silently without sending email.
	 *
	 * @return void
	 */
	public function test_request_reset_for_inactive_user_returns_silently(): void
	{
		$this->user_repository->save(
			User::create('Inactive User', new Email('inactive@example.com'), 'Secret123!', null, false)
		);

		$this->use_case->execute('inactive@example.com', 'http://localhost:8080/redefinir-senha');

		$this->assertCount(0, $this->token_repository->all());
		$this->assertCount(0, $this->mailer->sent_messages);
	}

	/**
	 * Test requesting password reset for soft-deleted user returns silently without sending email.
	 *
	 * @return void
	 */
	public function test_request_reset_for_deleted_user_returns_silently(): void
	{
		$this->user_repository->save(
			User::create(
				'Deleted User',
				new Email('deleted@example.com'),
				'Secret123!',
				null,
				true,
				new DateTime(),
				new DateTime(),
				new DateTime()
			)
		);

		$this->use_case->execute('deleted@example.com', 'http://localhost:8080/redefinir-senha');

		$this->assertCount(0, $this->token_repository->all());
		$this->assertCount(0, $this->mailer->sent_messages);
	}

	/**
	 * Test requesting password reset with custom expiration minutes sets expected expiration window.
	 *
	 * @return void
	 */
	public function test_request_reset_respects_configurable_expiration_minutes(): void
	{
		$custom_use_case = new RequestPasswordResetUseCase(
			$this->user_repository,
			$this->token_repository,
			$this->mailer,
			$this->template_renderer,
			30
		);

		$this->user_repository->save(
			User::create('Carlos', new Email('carlos@example.com'), 'Secret123!')
		);

		$before = new DateTime();
		$custom_use_case->execute('carlos@example.com', 'http://localhost:8080/redefinir-senha');

		$tokens = $this->token_repository->all();
		$this->assertCount(1, $tokens);
		$diff_seconds = $tokens[0]->get_expires_at()->getTimestamp() - $before->getTimestamp();
		$this->assertGreaterThanOrEqual(1795, $diff_seconds);
		$this->assertLessThanOrEqual(1805, $diff_seconds);
	}

	/**
	 * Test requesting password reset with invalid email throws InvalidArgumentException.
	 *
	 * @return void
	 */
	public function test_request_reset_with_invalid_email_throws_exception(): void
	{
		$this->expectException(InvalidArgumentException::class);

		$this->use_case->execute('not-an-email', 'http://localhost:8080/redefinir-senha');
	}
}
