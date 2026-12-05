<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ConflictException;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\UnauthorizedException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\domain\identity\UserSocialIdentity;
use app\domain\identity\value_objects\AuthProviderType;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\OAuthUserProfile;
use app\usecases\identity\CompleteOAuthLoginUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAuthProviderSettingRepository;
use tests\unit\mocks\repositories\MockRoleRepository;
use tests\unit\mocks\repositories\MockTransactionManager;
use tests\unit\mocks\repositories\MockUserRepository;
use tests\unit\mocks\repositories\MockUserSocialIdentityRepository;
use tests\unit\mocks\services\MockOAuthProviderClient;
use tests\unit\mocks\services\MockSecretEncryption;

/**
 * Test suite for CompleteOAuthLoginUseCase.
 */
class CompleteOAuthLoginUseCaseTest extends TestCase
{
	private MockAuthProviderSettingRepository $auth_provider_repository;
	private MockOAuthProviderClient $oauth_client;
	private MockSecretEncryption $secret_encryption;
	private MockUserRepository $user_repository;
	private MockRoleRepository $role_repository;
	private MockUserSocialIdentityRepository $social_identity_repository;
	private MockTransactionManager $transaction;
	private CompleteOAuthLoginUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->auth_provider_repository = new MockAuthProviderSettingRepository();
		$this->oauth_client = new MockOAuthProviderClient();
		$this->secret_encryption = new MockSecretEncryption();
		$this->user_repository = new MockUserRepository();
		$this->role_repository = new MockRoleRepository();
		$this->social_identity_repository = new MockUserSocialIdentityRepository();
		$this->transaction = new MockTransactionManager();

		$this->role_repository->save(Role::create('Administrador', RoleSlug::ADMIN, 'Admin', 1));
		$this->role_repository->save(Role::create('Estudante', RoleSlug::STUDENT, 'Student', 2));

		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::GOOGLE,
			true,
			'google-client-id',
			$this->secret_encryption->encrypt('google-secret'),
			null,
			false
		));

		$this->use_case = new CompleteOAuthLoginUseCase(
			$this->auth_provider_repository,
			$this->oauth_client,
			$this->secret_encryption,
			$this->user_repository,
			$this->role_repository,
			$this->social_identity_repository,
			$this->transaction
		);
	}

	/**
	 * Test callback rejects mismatched CSRF state.
	 *
	 * @return void
	 */
	public function test_invalid_state_throws_unauthorized_exception(): void
	{
		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid or expired OAuth state');

		$this->use_case->execute(
			AuthProvider::GOOGLE,
			'auth-code',
			'wrong-state',
			'expected-state',
			AuthProvider::GOOGLE,
			'verifier-123',
			'http://localhost:8080/entrar/oauth/callback/google'
		);
	}

	/**
	 * Test callback rejects disabled provider.
	 *
	 * @return void
	 */
	public function test_disabled_provider_throws_forbidden_exception(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::GOOGLE, false));

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Authentication method is disabled');

		$this->use_case->execute(
			AuthProvider::GOOGLE,
			'auth-code',
			'state-1',
			'state-1',
			AuthProvider::GOOGLE,
			'verifier-123',
			'http://localhost:8080/entrar/oauth/callback/google'
		);
	}

	/**
	 * Test callback rejects unverified email from OAuth provider.
	 *
	 * @return void
	 */
	public function test_unverified_provider_email_throws_unauthorized_exception(): void
	{
		$this->oauth_client->next_profile = new OAuthUserProfile(
			new AuthProviderType(AuthProvider::GOOGLE),
			'sub-unverified',
			new Email('unverified@gmail.com'),
			'Unverified',
			false
		);

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('OAuth email must be verified by the provider');

		$this->use_case->execute(
			AuthProvider::GOOGLE,
			'auth-code',
			'state-1',
			'state-1',
			AuthProvider::GOOGLE,
			'verifier-123',
			'http://localhost:8080/entrar/oauth/callback/google'
		);
	}

	/**
	 * Test callback blocks unknown email when auto_register is disabled.
	 *
	 * @return void
	 */
	public function test_unknown_email_with_auto_register_disabled_throws_unauthorized(): void
	{
		$this->oauth_client->next_profile = new OAuthUserProfile(
			new AuthProviderType(AuthProvider::GOOGLE),
			'sub-new-user',
			new Email('stranger@gmail.com'),
			'Stranger',
			true
		);

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid credentials');

		$this->use_case->execute(
			AuthProvider::GOOGLE,
			'auth-code',
			'state-1',
			'state-1',
			AuthProvider::GOOGLE,
			'verifier-123',
			'http://localhost:8080/entrar/oauth/callback/google'
		);
	}

	/**
	 * Test callback auto-registers passwordless student when allow_auto_register is true.
	 *
	 * @return void
	 */
	public function test_auto_registers_student_and_links_social_identity(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::GOOGLE,
			true,
			'google-client-id',
			$this->secret_encryption->encrypt('google-secret'),
			null,
			true
		));

		$this->oauth_client->next_profile = new OAuthUserProfile(
			new AuthProviderType(AuthProvider::GOOGLE),
			'google-sub-777',
			new Email('newstudent@gmail.com'),
			'New Student',
			true
		);

		$user = $this->use_case->execute(
			AuthProvider::GOOGLE,
			'auth-code',
			'state-1',
			'state-1',
			AuthProvider::GOOGLE,
			'verifier-123',
			'http://localhost:8080/entrar/oauth/callback/google'
		);

		$this->assertSame('New Student', $user->get_name());
		$this->assertNull($user->get_password());
		$this->assertTrue($user->is_email_verified());
		$this->assertSame(['student'], $user->get_roles());

		$linked = $this->social_identity_repository->find_by_provider_and_subject(AuthProvider::GOOGLE, 'google-sub-777');
		$this->assertNotNull($linked);
		$this->assertSame($user->get_id(), $linked->get_user_id());
	}

	/**
	 * Test callback links existing multi-role user by verified email and preserves multiple roles.
	 *
	 * @return void
	 */
	public function test_links_existing_multi_role_user_by_email(): void
	{
		$existing = $this->user_repository->save(User::create(
			'Multi User',
			new Email('multi@gmail.com'),
			'Secret123!',
			null,
			true,
			null,
			null,
			null,
			'admin',
			['admin', 'student']
		));
		$this->user_repository->sync_user_roles((int) $existing->get_id(), [1, 2]);

		$this->oauth_client->next_profile = new OAuthUserProfile(
			new AuthProviderType(AuthProvider::GOOGLE),
			'google-sub-multi',
			new Email('multi@gmail.com'),
			'Multi User',
			true
		);

		$authenticated = $this->use_case->execute(
			AuthProvider::GOOGLE,
			'auth-code',
			'state-1',
			'state-1',
			AuthProvider::GOOGLE,
			'verifier-123',
			'http://localhost:8080/entrar/oauth/callback/google'
		);

		$this->assertTrue($authenticated->has_multiple_roles());
		$this->assertTrue($authenticated->is_email_verified());
		$this->assertNotNull($this->social_identity_repository->find_by_user_and_provider((int) $existing->get_id(), AuthProvider::GOOGLE));
	}

	/**
	 * Test conflict thrown when user already has another subject linked on same provider.
	 *
	 * @return void
	 */
	public function test_conflicting_provider_subject_for_user_throws_conflict_exception(): void
	{
		$existing = $this->user_repository->save(User::create(
			'Linked User',
			new Email('linked@gmail.com'),
			'Secret123!',
			null,
			true,
			null,
			null,
			null,
			'student',
			['student']
		));
		$this->user_repository->sync_user_roles((int) $existing->get_id(), [2]);
		$this->social_identity_repository->save(UserSocialIdentity::create(
			(int) $existing->get_id(),
			AuthProvider::GOOGLE,
			'different-subject-id',
			new Email('linked@gmail.com')
		));

		$this->oauth_client->next_profile = new OAuthUserProfile(
			new AuthProviderType(AuthProvider::GOOGLE),
			'new-subject-id',
			new Email('linked@gmail.com'),
			'Linked User',
			true
		);

		$this->expectException(ConflictException::class);
		$this->expectExceptionMessage('OAuth account is already linked to another user');

		$this->use_case->execute(
			AuthProvider::GOOGLE,
			'auth-code',
			'state-1',
			'state-1',
			AuthProvider::GOOGLE,
			'verifier-123',
			'http://localhost:8080/entrar/oauth/callback/google'
		);
	}

	/**
	 * Test inactive user linked to existing social identity is blocked with ForbiddenException.
	 *
	 * @return void
	 */
	public function test_inactive_linked_user_throws_forbidden_exception(): void
	{
		$inactive = $this->user_repository->save(User::create(
			'Inactive User',
			new Email('inactive@gmail.com'),
			null,
			null,
			false,
			null,
			null,
			null,
			'student',
			['student']
		));
		$this->user_repository->sync_user_roles((int) $inactive->get_id(), [2]);
		$this->social_identity_repository->save(UserSocialIdentity::create(
			(int) $inactive->get_id(),
			AuthProvider::GOOGLE,
			'inactive-sub',
			new Email('inactive@gmail.com')
		));

		$this->oauth_client->next_profile = new OAuthUserProfile(
			new AuthProviderType(AuthProvider::GOOGLE),
			'inactive-sub',
			new Email('inactive@gmail.com'),
			'Inactive User',
			true
		);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Invalid credentials');

		$this->use_case->execute(
			AuthProvider::GOOGLE,
			'auth-code',
			'state-1',
			'state-1',
			AuthProvider::GOOGLE,
			'verifier-123',
			'http://localhost:8080/entrar/oauth/callback/google'
		);
	}
}
