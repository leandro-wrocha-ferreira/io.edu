<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\EmailVerificationToken;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\ConfirmEmailUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockEmailVerificationRepository;
use tests\unit\mocks\repositories\MockTransactionManager;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for ConfirmEmailUseCase.
 */
class ConfirmEmailUseCaseTest extends TestCase
{
	private MockUserRepository $user_repository;
	private MockEmailVerificationRepository $verification_repository;
	private MockTransactionManager $transaction;
	private ConfirmEmailUseCase $use_case;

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

		$this->use_case = new ConfirmEmailUseCase(
			$this->user_repository,
			$this->verification_repository,
			$this->transaction
		);
	}

	/**
	 * Test confirming email with a valid token marks user verified and token used.
	 *
	 * @return void
	 */
	public function test_confirm_email_successfully(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'Secret123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);

		$token = $this->verification_repository->create(
			EmailVerificationToken::create(
				(int) $user->get_id(),
				$token_hash,
				(new DateTime())->modify('+24 hours')
			)
		);

		$verified_user = $this->use_case->execute($plain_token);

		$this->assertTrue($verified_user->is_email_verified());
		$this->assertNotNull($verified_user->get_email_verified_at());
		$updated_token = $this->verification_repository->find_by_token_hash($token_hash);
		$this->assertNotNull($updated_token);
		$this->assertTrue($updated_token->is_used());
		$this->assertNotNull($token->get_id());
	}

	/**
	 * Test malformed token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_confirm_malformed_token_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid email verification token');

		$this->use_case->execute('short-invalid-token');
	}

	/**
	 * Test unknown token hash throws ValidationException.
	 *
	 * @return void
	 */
	public function test_confirm_unknown_token_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid email verification token');

		$this->use_case->execute(bin2hex(random_bytes(32)));
	}

	/**
	 * Test already used token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_confirm_used_token_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'Secret123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);

		$this->verification_repository->create(
			EmailVerificationToken::create(
				(int) $user->get_id(),
				$token_hash,
				(new DateTime())->modify('+24 hours'),
				null,
				new DateTime()
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Email verification token already used');

		$this->use_case->execute($plain_token);
	}

	/**
	 * Test expired token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_confirm_expired_token_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'Secret123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);

		$this->verification_repository->create(
			EmailVerificationToken::create(
				(int) $user->get_id(),
				$token_hash,
				(new DateTime())->modify('-1 hour')
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Email verification token expired');

		$this->use_case->execute($plain_token);
	}

	/**
	 * Test missing user for valid token throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_confirm_missing_user_throws_not_found_exception(): void
	{
		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);

		$this->verification_repository->create(
			EmailVerificationToken::create(
				99999,
				$token_hash,
				(new DateTime())->modify('+24 hours')
			)
		);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('User not found');

		$this->use_case->execute($plain_token);
	}
}
