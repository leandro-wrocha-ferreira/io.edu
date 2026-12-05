<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\PasswordResetToken;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\ValidatePasswordResetTokenUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockPasswordResetTokenRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for ValidatePasswordResetTokenUseCase.
 */
class ValidatePasswordResetTokenUseCaseTest extends TestCase
{
	private MockPasswordResetTokenRepository $token_repository;
	private MockUserRepository $user_repository;
	private ValidatePasswordResetTokenUseCase $use_case;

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
		$this->use_case = new ValidatePasswordResetTokenUseCase(
			$this->token_repository,
			$this->user_repository
		);
	}

	/**
	 * Test validating a valid token for an active user returns the token entity.
	 *
	 * @return void
	 */
	public function test_valid_token_returns_entity(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'Secret123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('+60 minutes')
			)
		);

		$result = $this->use_case->execute($plain_token);

		$this->assertEquals((int) $user->get_id(), $result->get_user_id());
		$this->assertTrue($result->is_valid());
	}

	/**
	 * Test empty token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_empty_token_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute('   ');
	}

	/**
	 * Test non-existent token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_non_existent_token_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute(bin2hex(random_bytes(32)));
	}

	/**
	 * Test expired token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_expired_token_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'Secret123!')
		);
		$plain_token = bin2hex(random_bytes(32));
		$this->token_repository->create(
			PasswordResetToken::create(
				(int) $user->get_id(),
				hash('sha256', $plain_token),
				(new DateTime())->modify('-1 minute')
			)
		);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Password reset token is invalid or has expired');

		$this->use_case->execute($plain_token);
	}

	/**
	 * Test already used token throws ValidationException.
	 *
	 * @return void
	 */
	public function test_used_token_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'Secret123!')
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

		$this->use_case->execute($plain_token);
	}

	/**
	 * Test token belonging to inactive user throws ValidationException.
	 *
	 * @return void
	 */
	public function test_inactive_user_token_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create('Inactive', new Email('inactive@example.com'), 'Secret123!', null, false)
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

		$this->use_case->execute($plain_token);
	}

	/**
	 * Test token belonging to soft-deleted user throws ValidationException.
	 *
	 * @return void
	 */
	public function test_deleted_user_token_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(
			User::create(
				'Deleted',
				new Email('deleted@example.com'),
				'Secret123!',
				null,
				true,
				new DateTime(),
				new DateTime(),
				new DateTime()
			)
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

		$this->use_case->execute($plain_token);
	}
}
