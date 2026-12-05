<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\PasswordResetToken;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\ResetPasswordUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockPasswordResetTokenRepository;
use tests\unit\mocks\repositories\MockTransactionManager;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for ResetPasswordUseCase.
 */
class ResetPasswordUseCaseTest extends TestCase
{
	private MockPasswordResetTokenRepository $token_repository;
	private MockUserRepository $user_repository;
	private MockTransactionManager $transaction;
	private ResetPasswordUseCase $use_case;

	/**
	 * Set up test dependencies before each test.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->token_repository = new MockPasswordResetTokenRepository();
		$this->user_repository = new MockUserRepository();
		$this->transaction = new MockTransactionManager();
		$this->use_case = new ResetPasswordUseCase(
			$this->token_repository,
			$this->user_repository,
			$this->transaction
		);
	}

	/**
	 * Test successful password reset updates password, marks token as used, and invalidates other tokens.
	 *
	 * @return void
	 */
	public function test_reset_password_successfully(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'OldPass123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$used_token = $this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('+60 minutes')
			)
		);
		$other_pending = $this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', bin2hex(random_bytes(32))),
				(new DateTime())->modify('+60 minutes')
			)
		);

		$this->use_case->execute($plain_token, 'NewStrong123!', 'NewStrong123!');

		$updated_user = $this->user_repository->find_by_id((int) $user->get_id());
		$this->assertNotNull($updated_user);
		$this->assertTrue($updated_user->get_password()->verify('NewStrong123!'));
		$this->assertFalse($updated_user->get_password()->verify('OldPass123!'));
		$this->assertTrue($used_token->is_used());
		$this->assertTrue($other_pending->is_used());
	}

	/**
	 * Test resetting password with weak password throws ValidationException.
	 *
	 * @return void
	 */
	public function test_reset_password_with_weak_password_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'OldPass123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$token = $this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('+60 minutes')
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password must be at least 8 characters long and include uppercase, lowercase, number, and special character');

		try {
			$this->use_case->execute($plain_token, 'weak123', 'weak123');
		} finally {
			$this->assertFalse($token->is_used());
		}
	}

	/**
	 * Test resetting password with mismatched confirmation throws ValidationException.
	 *
	 * @return void
	 */
	public function test_reset_password_with_mismatched_confirmation_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'OldPass123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('+60 minutes')
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password confirmation does not match');

		$this->use_case->execute($plain_token, 'NewStrong123!', 'Different123!');
	}

	/**
	 * Test resetting password with expired token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_reset_password_with_expired_token_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'OldPass123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('-5 minutes')
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute($plain_token, 'NewStrong123!', 'NewStrong123!');
	}

	/**
	 * Test resetting password with already used token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_reset_password_with_used_token_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'OldPass123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('+60 minutes'),
				null,
				new DateTime()
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute($plain_token, 'NewStrong123!', 'NewStrong123!');
	}

	/**
	 * Test resetting password for inactive user throws ValidationException.
	 *
	 * @return void
	 */
	public function test_reset_password_for_inactive_user_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Inactive', new Email('inactive@example.com'), 'OldPass123!', null, false)
		);
		$plain_token = bin2hex(random_bytes(32));
		$this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('+60 minutes')
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute($plain_token, 'NewStrong123!', 'NewStrong123!');
	}

	/**
	 * Test resetting password with empty token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_reset_password_with_empty_token_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute('   ', 'NewStrong123!', 'NewStrong123!');
	}

	/**
	 * Test resetting password with non-existent token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_reset_password_with_non_existent_token_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute(bin2hex(random_bytes(32)), 'NewStrong123!', 'NewStrong123!');
	}

	/**
	 * Test resetting password for soft-deleted user throws ValidationException.
	 *
	 * @return void
	 */
	public function test_reset_password_for_soft_deleted_user_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Deleted', new Email('deleted@example.com'), 'OldPass123!', null, true, null, null, new DateTime())
		);
		$plain_token = bin2hex(random_bytes(32));
		$this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('+60 minutes')
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute($plain_token, 'NewStrong123!', 'NewStrong123!');
	}
}
