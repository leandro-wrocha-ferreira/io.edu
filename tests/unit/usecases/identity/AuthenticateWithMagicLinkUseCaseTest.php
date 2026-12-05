<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\UnauthorizedException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\MagicLinkToken;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\AuthenticateWithMagicLinkUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAuthProviderSettingRepository;
use tests\unit\mocks\repositories\MockMagicLinkTokenRepository;
use tests\unit\mocks\repositories\MockRoleRepository;
use tests\unit\mocks\repositories\MockTransactionManager;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Test suite for AuthenticateWithMagicLinkUseCase.
 */
class AuthenticateWithMagicLinkUseCaseTest extends TestCase
{
	private MockAuthProviderSettingRepository $auth_provider_repository;
	private MockMagicLinkTokenRepository $magic_link_repository;
	private MockUserRepository $user_repository;
	private MockRoleRepository $role_repository;
	private MockTransactionManager $transaction;
	private AuthenticateWithMagicLinkUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->auth_provider_repository = new MockAuthProviderSettingRepository();
		$this->magic_link_repository = new MockMagicLinkTokenRepository();
		$this->user_repository = new MockUserRepository();
		$this->role_repository = new MockRoleRepository();
		$this->transaction = new MockTransactionManager();

		$this->role_repository->save(Role::create('Administrador', RoleSlug::ADMIN, 'Admin', 1));
		$this->role_repository->save(Role::create('Estudante', RoleSlug::STUDENT, 'Student', 2));

		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::MAGIC_LINK,
			true,
			null,
			null,
			null,
			false,
			['ttl_minutes' => 15, 'allow_auto_register' => false]
		));

		$this->use_case = new AuthenticateWithMagicLinkUseCase(
			$this->auth_provider_repository,
			$this->magic_link_repository,
			$this->user_repository,
			$this->role_repository,
			$this->transaction
		);
	}

	/**
	 * Test authenticating with magic link when disabled throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_disabled_magic_link_throws_forbidden_exception(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::MAGIC_LINK, false));

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Authentication method is disabled');

		$this->use_case->execute('any-token');
	}

	/**
	 * Test invalid or unknown token throws UnauthorizedException.
	 *
	 * @return void
	 */
	public function test_unknown_token_throws_unauthorized_exception(): void
	{
		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid or expired magic link token');

		$this->use_case->execute('nonexistent-token');
	}

	/**
	 * Test expired token throws UnauthorizedException.
	 *
	 * @return void
	 */
	public function test_expired_token_throws_unauthorized_exception(): void
	{
		$plain = 'expired-token-hex';
		$this->magic_link_repository->save(MagicLinkToken::create(
			new Email('student@example.com'),
			hash('sha256', $plain),
			(new DateTime())->modify('-2 minutes')
		));

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid or expired magic link token');

		$this->use_case->execute($plain);
	}

	/**
	 * Test already used token throws UnauthorizedException.
	 *
	 * @return void
	 */
	public function test_used_token_throws_unauthorized_exception(): void
	{
		$plain = 'used-token-hex';
		$this->magic_link_repository->save(MagicLinkToken::create(
			new Email('student@example.com'),
			hash('sha256', $plain),
			(new DateTime())->modify('+10 minutes'),
			null,
			new DateTime()
		));

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Magic link token has already been used');

		$this->use_case->execute($plain);
	}

	/**
	 * Test valid token authenticates existing multi-role user, marks token used, and verifies email.
	 *
	 * @return void
	 */
	public function test_valid_token_authenticates_existing_user_and_marks_token_used(): void
	{
		$user = $this->user_repository->save(User::create(
			'Multi User',
			new Email('multi@example.com'),
			'Secret123!',
			null,
			true,
			null,
			null,
			null,
			'admin',
			['admin', 'student']
		));
		$this->user_repository->sync_user_roles((int) $user->get_id(), [1, 2]);

		$plain = 'valid-token-64';
		$token_hash = hash('sha256', $plain);
		$this->magic_link_repository->save(MagicLinkToken::create(
			new Email('multi@example.com'),
			$token_hash,
			(new DateTime())->modify('+15 minutes')
		));

		$authenticated = $this->use_case->execute($plain);

		$this->assertSame('Multi User', $authenticated->get_name());
		$this->assertTrue($authenticated->has_multiple_roles());
		$this->assertTrue($authenticated->is_email_verified());

		$persisted_token = $this->magic_link_repository->find_by_token_hash($token_hash);
		$this->assertNotNull($persisted_token);
		$this->assertTrue($persisted_token->is_used());
	}

	/**
	 * Test valid token for unknown email auto-registers student when allow_auto_register is true.
	 *
	 * @return void
	 */
	public function test_valid_token_auto_registers_student_when_enabled(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::MAGIC_LINK,
			true,
			null,
			null,
			null,
			true,
			['ttl_minutes' => 15, 'allow_auto_register' => true]
		));

		$plain = 'auto-register-token';
		$this->magic_link_repository->save(MagicLinkToken::create(
			new Email('joao.silva@example.com'),
			hash('sha256', $plain),
			(new DateTime())->modify('+15 minutes')
		));

		$user = $this->use_case->execute($plain);

		$this->assertSame('Joao Silva', $user->get_name());
		$this->assertNull($user->get_password());
		$this->assertTrue($user->is_email_verified());
		$this->assertSame(['student'], $user->get_roles());
	}

	/**
	 * Test valid token for unknown email throws UnauthorizedException when auto-register is disabled.
	 *
	 * @return void
	 */
	public function test_valid_token_without_auto_register_throws_unauthorized_for_unknown_user(): void
	{
		$plain = 'unknown-user-token';
		$this->magic_link_repository->save(MagicLinkToken::create(
			new Email('nobody@example.com'),
			hash('sha256', $plain),
			(new DateTime())->modify('+15 minutes')
		));

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid credentials');

		$this->use_case->execute($plain);
	}

	/**
	 * Test inactive user throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_inactive_user_throws_forbidden_exception(): void
	{
		$user = $this->user_repository->save(User::create(
			'Inactive',
			new Email('inactive@example.com'),
			null,
			null,
			false,
			null,
			null,
			null,
			'student',
			['student']
		));
		$this->user_repository->sync_user_roles((int) $user->get_id(), [2]);

		$plain = 'inactive-token';
		$this->magic_link_repository->save(MagicLinkToken::create(
			new Email('inactive@example.com'),
			hash('sha256', $plain),
			(new DateTime())->modify('+15 minutes')
		));

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Invalid credentials');

		$this->use_case->execute($plain);
	}
}
