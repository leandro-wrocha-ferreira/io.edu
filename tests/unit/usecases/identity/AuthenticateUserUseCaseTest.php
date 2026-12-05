<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\UnauthorizedException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\AuthenticateUserUseCase;
use tests\unit\mocks\repositories\MockAuthProviderSettingRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Test suite for AuthenticateUserUseCase.
 *
 * Covers password auth provider check, passwordless accounts, valid authentication,
 * missing roles block, invalid email, invalid password, unverified email,
 * and deactivated/inactive account scenarios.
 */
class AuthenticateUserUseCaseTest extends \PHPUnit\Framework\TestCase
{
	/** @var MockUserRepository */
	private MockUserRepository $mock_repository;

	/** @var MockAuthProviderSettingRepository */
	private MockAuthProviderSettingRepository $auth_provider_repository;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->mock_repository = new MockUserRepository();
		$this->auth_provider_repository = new MockAuthProviderSettingRepository();
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::PASSWORD, true));
	}

	/**
	 * Test successful authentication with valid credentials and assigned role.
	 *
	 * @return void
	 */
	public function test_authenticate_with_valid_credentials(): void
	{
		$email = new Email('john@example.com');
		$user = User::create('John', $email, 'password123', null, true, null, null, null, 'admin');
		$user->mark_email_verified();

		$this->mock_repository->save($user);

		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);
		$result = $use_case->execute('john@example.com', 'password123');

		$this->assertEquals('John', $result->get_name());
		$this->assertEquals(['admin'], $result->get_roles());
	}

	/**
	 * Test that authentication blocks login when password provider is disabled.
	 *
	 * @return void
	 */
	public function test_authenticate_when_password_method_disabled_throws_forbidden_exception(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::PASSWORD, false));

		$email = new Email('john@example.com');
		$user = User::create('John', $email, 'password123', null, true, null, null, null, 'admin');
		$user->mark_email_verified();
		$this->mock_repository->save($user);

		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Authentication method is disabled');
		$use_case->execute('john@example.com', 'password123');
	}

	/**
	 * Test that passwordless users (social/magic link with null password) fail cleanly without type error.
	 *
	 * @return void
	 */
	public function test_authenticate_passwordless_user_throws_unauthorized_exception(): void
	{
		$email = new Email('social@example.com');
		$user = User::create('Social User', $email, null, null, true, null, null, null, 'student');
		$user->mark_email_verified();
		$this->mock_repository->save($user);

		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid credentials');
		$use_case->execute('social@example.com', 'anypassword123');
	}

	/**
	 * Test that authentication blocks users without any assigned role.
	 *
	 * @return void
	 */
	public function test_authenticate_user_without_roles_throws_unauthorized_exception(): void
	{
		$email = new Email('norole@example.com');
		$user = User::create('No Role User', $email, 'password123');

		$this->mock_repository->save($user);

		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid credentials');
		$use_case->execute('norole@example.com', 'password123');
	}

	/**
	 * Test that authentication throws exception for non-existing email.
	 *
	 * @return void
	 */
	public function test_authenticate_with_invalid_email_throws_exception(): void
	{
		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid credentials');
		$use_case->execute('notfound@example.com', 'password123');
	}

	/**
	 * Test that authentication throws exception for wrong password.
	 *
	 * @return void
	 */
	public function test_authenticate_with_invalid_password_throws_exception(): void
	{
		$email = new Email('john@example.com');
		$user = User::create('John', $email, 'correctpassword', null, true, null, null, null, 'student');

		$this->mock_repository->save($user);

		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid credentials');
		$use_case->execute('john@example.com', 'wrongpassword');
	}

	/**
	 * Test that authentication throws exception for deactivated account.
	 *
	 * @return void
	 */
	public function test_authenticate_with_deactivated_account_throws_exception(): void
	{
		$email = new Email('deleted@example.com');
		$user = User::create('Deleted User', $email, 'password123', null, true, null, null, null, 'student');

		$saved_user = $this->mock_repository->save($user);
		$this->mock_repository->delete($saved_user);

		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Invalid credentials');
		$use_case->execute('deleted@example.com', 'password123');
	}

	/**
	 * Test that authentication throws exception for inactive account.
	 *
	 * @return void
	 */
	public function test_authenticate_with_inactive_account_throws_exception(): void
	{
		$email = new Email('inactive@example.com');
		$user = User::create('Inactive User', $email, 'password123', null, false, null, null, null, 'student');

		$this->mock_repository->save($user);

		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Invalid credentials');
		$use_case->execute('inactive@example.com', 'password123');
	}

	/**
	 * Test that authentication throws ForbiddenException when email is not verified.
	 *
	 * @return void
	 */
	public function test_authenticate_with_unverified_email_throws_forbidden_exception(): void
	{
		$email = new Email('unverified@example.com');
		$user = User::create('Unverified User', $email, 'password123', null, true, null, null, null, 'student');

		$this->mock_repository->save($user);

		$use_case = new AuthenticateUserUseCase($this->mock_repository, $this->auth_provider_repository);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Email address not verified');
		$use_case->execute('unverified@example.com', 'password123');
	}
}
