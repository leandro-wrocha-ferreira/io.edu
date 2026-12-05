<?php

namespace app\usecases\identity;

use app\domain\exceptions\ConflictException;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\UnauthorizedException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;
use app\domain\identity\repositories\RoleRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\repositories\UserSocialIdentityRepositoryInterface;
use app\domain\identity\services\OAuthProviderClientInterface;
use app\domain\identity\services\SecretEncryptionInterface;
use app\domain\identity\User;
use app\domain\identity\UserSocialIdentity;
use app\domain\identity\value_objects\AuthProviderType;
use app\infrastructure\database\TransactionInterface;
use DateTime;

/**
 * Use case for completing OAuth 2.0 / OIDC login callback, linking or registering user accounts.
 */
class CompleteOAuthLoginUseCase
{
	private AuthProviderSettingRepositoryInterface $auth_provider_repository;
	private OAuthProviderClientInterface $oauth_client;
	private SecretEncryptionInterface $secret_encryption;
	private UserRepositoryInterface $user_repository;
	private RoleRepositoryInterface $role_repository;
	private UserSocialIdentityRepositoryInterface $social_identity_repository;
	private TransactionInterface $transaction;

	/**
	 * Constructor.
	 *
	 * @param AuthProviderSettingRepositoryInterface $auth_provider_repository Auth provider settings repository
	 * @param OAuthProviderClientInterface $oauth_client OAuth provider client
	 * @param SecretEncryptionInterface $secret_encryption Secret decryption service
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param RoleRepositoryInterface $role_repository Role repository
	 * @param UserSocialIdentityRepositoryInterface $social_identity_repository Social identity repository
	 * @param TransactionInterface $transaction Database transaction runner
	 */
	public function __construct(
		AuthProviderSettingRepositoryInterface $auth_provider_repository,
		OAuthProviderClientInterface $oauth_client,
		SecretEncryptionInterface $secret_encryption,
		UserRepositoryInterface $user_repository,
		RoleRepositoryInterface $role_repository,
		UserSocialIdentityRepositoryInterface $social_identity_repository,
		TransactionInterface $transaction
	)
	{
		$this->auth_provider_repository = $auth_provider_repository;
		$this->oauth_client = $oauth_client;
		$this->secret_encryption = $secret_encryption;
		$this->user_repository = $user_repository;
		$this->role_repository = $role_repository;
		$this->social_identity_repository = $social_identity_repository;
		$this->transaction = $transaction;
	}

	/**
	 * Validate OAuth callback state, exchange code, and resolve the authenticated User.
	 *
	 * @param string $provider Provider slug
	 * @param string $code Authorization code
	 * @param string $state Returned CSRF state
	 * @param string|null $expected_state Expected state stored in session
	 * @param string|null $expected_provider Expected provider stored in session
	 * @param string|null $code_verifier PKCE verifier stored in session
	 * @param string $redirect_uri Registered callback URI
	 * @return User Authenticated User entity
	 * @throws ValidationException When provider or credentials are invalid
	 * @throws ForbiddenException When authentication method is disabled or account is inactive/deleted
	 * @throws UnauthorizedException When state/code fails, email is unverified, user has no roles, or auto-register is disabled
	 * @throws ConflictException When user is already linked to a different provider subject
	 * @throws NotFoundException When default student role does not exist
	 */
	public function execute(
		string $provider,
		string $code,
		string $state,
		?string $expected_state,
		?string $expected_provider,
		?string $code_verifier,
		string $redirect_uri
	): User
	{
		$provider_type = new AuthProviderType($provider);
		if (!$provider_type->is_oauth()) {
			throw new ValidationException('Invalid authentication provider');
		}

		$provider_slug = (string) $provider_type;
		$setting = $this->auth_provider_repository->find_by_provider($provider_slug);
		if ($setting === null || !$setting->is_enabled()) {
			throw new ForbiddenException('Authentication method is disabled');
		}

		if (
			$expected_state === null
			|| $expected_state === ''
			|| $state === ''
			|| !hash_equals($expected_state, $state)
			|| $expected_provider !== $provider_slug
			|| $code_verifier === null
			|| $code_verifier === ''
		) {
			throw new UnauthorizedException('Invalid or expired OAuth state');
		}

		if (trim($code) === '') {
			throw new UnauthorizedException('OAuth authorization code is missing');
		}

		if (!$setting->has_oauth_credentials()) {
			throw new ValidationException('OAuth provider client ID and secret are required to enable this method');
		}

		$client_secret = $this->secret_encryption->decrypt((string) $setting->get_client_secret_encrypted());
		$profile = $this->oauth_client->fetch_user_profile(
			$setting,
			$client_secret,
			$redirect_uri,
			$code,
			$code_verifier
		);

		if (!$profile->is_email_verified()) {
			throw new UnauthorizedException('OAuth email must be verified by the provider');
		}

		/** @var User $authenticated_user */
		$authenticated_user = $this->transaction->run(function () use ($provider_type, $provider_slug, $setting, $profile): User {
			$existing_identity = $this->social_identity_repository->find_by_provider_and_subject(
				$provider_slug,
				$profile->get_provider_user_id()
			);

			if ($existing_identity !== null) {
				$user = $this->user_repository->find_by_id($existing_identity->get_user_id());
				if ($user === null) {
					throw new UnauthorizedException('Invalid credentials');
				}

				$this->assert_user_can_authenticate($user);

				$user = $this->ensure_email_verified($user);
				$existing_identity->record_login(new DateTime(), $profile->get_email());
				$this->social_identity_repository->save($existing_identity);

				return $user;
			}

			$user = $this->user_repository->find_by_email($profile->get_email());
			if ($user !== null) {
				$this->assert_user_can_authenticate($user);

				$user_id = (int) $user->get_id();
				$linked_identity = $this->social_identity_repository->find_by_user_and_provider($user_id, $provider_slug);
				if ($linked_identity !== null && $linked_identity->get_provider_user_id() !== $profile->get_provider_user_id()) {
					throw new ConflictException('OAuth account is already linked to another user');
				}

				$user = $this->ensure_email_verified($user);

				if ($linked_identity === null) {
					$new_identity = UserSocialIdentity::create(
						$user_id,
						$provider_type,
						$profile->get_provider_user_id(),
						$profile->get_email(),
						new DateTime()
					);
					$this->social_identity_repository->save($new_identity);
				}

				return $user;
			}

			if (!$setting->allows_auto_register()) {
				throw new UnauthorizedException('Invalid credentials');
			}

			$student_role = $this->role_repository->find_by_slug(RoleSlug::STUDENT);
			if ($student_role === null) {
				throw new NotFoundException('Role not found');
			}

			$new_user = User::create(
				$profile->get_name(),
				$profile->get_email(),
				null,
				null,
				true,
				null,
				null,
				null,
				RoleSlug::STUDENT,
				[RoleSlug::STUDENT],
				new DateTime()
			);

			$persisted_user = $this->user_repository->save($new_user);
			$persisted_user_id = (int) $persisted_user->get_id();
			$this->user_repository->sync_user_roles($persisted_user_id, [(int) $student_role->get_id()]);
			$persisted_user->set_roles([RoleSlug::STUDENT]);

			$identity = UserSocialIdentity::create(
				$persisted_user_id,
				$provider_type,
				$profile->get_provider_user_id(),
				$profile->get_email(),
				new DateTime()
			);
			$this->social_identity_repository->save($identity);

			return $persisted_user;
		});

		return $authenticated_user;
	}

	/**
	 * Ensure user account is active, not deleted, and has at least one assigned role.
	 *
	 * @param User $user User entity
	 * @return void
	 * @throws ForbiddenException When account is deactivated or deleted
	 * @throws UnauthorizedException When user has no roles
	 */
	private function assert_user_can_authenticate(User $user): void
	{
		if ($user->is_deleted() || !$user->is_active()) {
			throw new ForbiddenException('Invalid credentials');
		}

		if (empty($user->get_roles())) {
			throw new UnauthorizedException('Invalid credentials');
		}
	}

	/**
	 * Mark email as verified if not already verified while preserving loaded role slugs.
	 *
	 * @param User $user User entity
	 * @return User
	 */
	private function ensure_email_verified(User $user): User
	{
		if ($user->is_email_verified()) {
			return $user;
		}

		$roles = $user->get_roles();
		$user->mark_email_verified();
		$saved_user = $this->user_repository->save($user);
		$saved_user->set_roles($roles);

		return $saved_user;
	}
}
