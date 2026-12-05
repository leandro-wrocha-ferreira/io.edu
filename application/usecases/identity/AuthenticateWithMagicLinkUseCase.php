<?php

namespace app\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\UnauthorizedException;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;
use app\domain\identity\repositories\MagicLinkTokenRepositoryInterface;
use app\domain\identity\repositories\RoleRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\User;
use app\infrastructure\database\TransactionInterface;
use DateTime;

/**
 * Use case for authenticating a user via a one-time magic link token.
 */
class AuthenticateWithMagicLinkUseCase
{
	private AuthProviderSettingRepositoryInterface $auth_provider_repository;
	private MagicLinkTokenRepositoryInterface $magic_link_repository;
	private UserRepositoryInterface $user_repository;
	private RoleRepositoryInterface $role_repository;
	private TransactionInterface $transaction;

	/**
	 * Constructor.
	 *
	 * @param AuthProviderSettingRepositoryInterface $auth_provider_repository Auth provider settings repository
	 * @param MagicLinkTokenRepositoryInterface $magic_link_repository Magic link token repository
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param RoleRepositoryInterface $role_repository Role repository
	 * @param TransactionInterface $transaction Database transaction runner
	 */
	public function __construct(
		AuthProviderSettingRepositoryInterface $auth_provider_repository,
		MagicLinkTokenRepositoryInterface $magic_link_repository,
		UserRepositoryInterface $user_repository,
		RoleRepositoryInterface $role_repository,
		TransactionInterface $transaction
	)
	{
		$this->auth_provider_repository = $auth_provider_repository;
		$this->magic_link_repository = $magic_link_repository;
		$this->user_repository = $user_repository;
		$this->role_repository = $role_repository;
		$this->transaction = $transaction;
	}

	/**
	 * Validate a plain magic link token, consume it, and return the authenticated User.
	 *
	 * @param string $plain_token Plain hexadecimal token from URL
	 * @return User Authenticated User entity
	 * @throws ForbiddenException When magic_link is disabled or account is inactive/deleted
	 * @throws UnauthorizedException When token is invalid, expired, already used, user has no roles, or auto-register is disabled
	 * @throws NotFoundException When default student role does not exist
	 */
	public function execute(string $plain_token): User
	{
		$setting = $this->auth_provider_repository->find_by_provider(AuthProvider::MAGIC_LINK);
		if ($setting === null || !$setting->is_enabled()) {
			throw new ForbiddenException('Authentication method is disabled');
		}

		$clean_token = trim($plain_token);
		if ($clean_token === '') {
			throw new UnauthorizedException('Invalid or expired magic link token');
		}

		$token_hash = hash('sha256', $clean_token);
		$token = $this->magic_link_repository->find_by_token_hash($token_hash);
		if ($token === null) {
			throw new UnauthorizedException('Invalid or expired magic link token');
		}

		if ($token->is_used()) {
			throw new UnauthorizedException('Magic link token has already been used');
		}

		if ($token->is_expired()) {
			throw new UnauthorizedException('Invalid or expired magic link token');
		}

		/** @var User $authenticated_user */
		$authenticated_user = $this->transaction->run(function () use ($token, $setting): User {
			$token->mark_used();
			$this->magic_link_repository->save($token);

			$user = $this->user_repository->find_by_email($token->get_email());
			if ($user === null) {
				if (!$setting->allows_auto_register()) {
					throw new UnauthorizedException('Invalid credentials');
				}

				$student_role = $this->role_repository->find_by_slug(RoleSlug::STUDENT);
				if ($student_role === null) {
					throw new NotFoundException('Role not found');
				}

				$display_name = $this->derive_display_name_from_email((string) $token->get_email());
				$new_user = User::create(
					$display_name,
					$token->get_email(),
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
				$this->user_repository->sync_user_roles((int) $persisted_user->get_id(), [(int) $student_role->get_id()]);
				$persisted_user->set_roles([RoleSlug::STUDENT]);

				return $persisted_user;
			}

			if ($user->is_deleted() || !$user->is_active()) {
				throw new ForbiddenException('Invalid credentials');
			}

			if (empty($user->get_roles())) {
				throw new UnauthorizedException('Invalid credentials');
			}

			if (!$user->is_email_verified()) {
				$roles = $user->get_roles();
				$user->mark_email_verified();
				$user = $this->user_repository->save($user);
				$user->set_roles($roles);
			}

			return $user;
		});

		return $authenticated_user;
	}

	/**
	 * Derive a readable fallback name from an email address local part.
	 *
	 * @param string $email Email address
	 * @return string
	 */
	private function derive_display_name_from_email(string $email): string
	{
		$local_part = explode('@', $email)[0] ?? '';
		$cleaned = trim(str_replace(['.', '_', '-'], ' ', $local_part));
		return $cleaned !== '' ? ucwords($cleaned) : 'Estudante';
	}
}
