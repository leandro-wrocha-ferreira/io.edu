<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\EmailVerificationToken;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\ResendEmailVerificationUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockEmailTemplateRenderer;
use tests\unit\mocks\ports\MockMailer;
use tests\unit\mocks\repositories\MockEmailVerificationRepository;
use tests\unit\mocks\repositories\MockTransactionManager;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for ResendEmailVerificationUseCase.
 */
class ResendEmailVerificationUseCaseTest extends TestCase
{
	private MockUserRepository $user_repository;
	private MockEmailVerificationRepository $verification_repository;
	private MockTransactionManager $transaction;
	private MockMailer $mailer;
	private MockEmailTemplateRenderer $template_renderer;
	private ResendEmailVerificationUseCase $use_case;

	/**
	 * Set up test dependencies before each test.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->user_repository = new MockUserRepository();
		$this->verification_repository = new MockEmailVerificationRepository();
		$this->transaction = new MockTransactionManager();
		$this->mailer = new MockMailer();
		$this->template_renderer = new MockEmailTemplateRenderer();

		$this->use_case = new ResendEmailVerificationUseCase(
			$this->user_repository,
			$this->verification_repository,
			$this->transaction,
			$this->mailer,
			$this->template_renderer
		);
	}

	/**
	 * Test resending verification email invalidates previous token and sends new email.
	 *
	 * @return void
	 */
	public function test_resend_verification_email_successfully(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'Secret123!')
		);
		$old_hash = hash('sha256', bin2hex(random_bytes(32)));
		$old_token = $this->verification_repository->create(
			EmailVerificationToken::create(
				(int) $user->get_id(),
				$old_hash,
				(new DateTime())->modify('+24 hours'),
				null,
				null,
				(new DateTime())->modify('-120 seconds')
			)
		);

		$this->use_case->execute('maria@example.com', 'http://localhost:8080/confirmar-email', 'IO.EDU');

		$this->assertTrue($old_token->is_used());
		$latest_token = $this->verification_repository->find_latest_pending_by_user_id((int) $user->get_id());
		$this->assertNotNull($latest_token);
		$this->assertNotEquals($old_hash, $latest_token->get_token_hash());
		$this->assertCount(1, $this->template_renderer->rendered_calls);
		$this->assertEquals('confirm_email', $this->template_renderer->rendered_calls[0]['template']);
		$this->assertCount(1, $this->mailer->sent_messages);
	}

	/**
	 * Test resending for non-existent email returns silently without sending.
	 *
	 * @return void
	 */
	public function test_resend_for_non_existent_email_returns_silently(): void
	{
		$this->use_case->execute('unknown@example.com', 'http://localhost:8080/confirmar-email');

		$this->assertCount(0, $this->mailer->sent_messages);
	}

	/**
	 * Test resending for already verified user returns silently without sending.
	 *
	 * @return void
	 */
	public function test_resend_for_verified_user_returns_silently(): void
	{
		$user = User::create('Verified', new Email('verified@example.com'), 'Secret123!');
		$user->mark_email_verified();
		$this->user_repository->save($user);

		$this->use_case->execute('verified@example.com', 'http://localhost:8080/confirmar-email');

		$this->assertCount(0, $this->mailer->sent_messages);
	}

	/**
	 * Test resending for inactive user returns silently without sending.
	 *
	 * @return void
	 */
	public function test_resend_for_inactive_user_returns_silently(): void
	{
		$this->user_repository->save(
			User::create('Inactive', new Email('inactive@example.com'), 'Secret123!', null, false)
		);

		$this->use_case->execute('inactive@example.com', 'http://localhost:8080/confirmar-email');

		$this->assertCount(0, $this->mailer->sent_messages);
	}

	/**
	 * Test resending within 60-second cooldown throws ValidationException.
	 *
	 * @return void
	 */
	public function test_resend_within_cooldown_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'Secret123!')
		);
		$this->verification_repository->create(
			EmailVerificationToken::create(
				(int) $user->get_id(),
				hash('sha256', bin2hex(random_bytes(32))),
				(new DateTime())->modify('+24 hours'),
				null,
				null,
				new DateTime()
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Please wait before requesting another verification email');

		$this->use_case->execute('maria@example.com', 'http://localhost:8080/confirmar-email');
	}
}
