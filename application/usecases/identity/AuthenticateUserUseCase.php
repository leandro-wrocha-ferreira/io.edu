<?php

namespace app\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\UnauthorizedException;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;

/**
 * Use case for authenticating a user with email and password.
 *
 * Validates that password authentication is enabled, verifies credentials,
 * account status, email verification, and assigned roles.
 */
class AuthenticateUserUseCase
{
	private UserRepositoryInterface $user_repository;
	private AuthProviderSettingRepositoryInterface $auth_provider_repository;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param AuthProviderSettingRepositoryInterface $auth_provider_repository Auth provider settings repository
	 */
	public function __construct(
		UserRepositoryInterface $user_repository,
		AuthProviderSettingRepositoryInterface $auth_provider_repository
	)
	{
		$this->user_repository = $user_repository;
		$this->auth_provider_repository = $auth_provider_repository;
	}

	/**
	 * Execute password-based authentication.
	 *
	 * @param string $email User email
	 * @param string $password Plain text password
	 * @return User Authenticated user entity
	 * @throws UnauthorizedException When credentials are invalid, password is missing, or user has no roles
	 * @throws ForbiddenException When password login is disabled, account is deactivated/deleted, or email is unverified
	 */
	public function execute(string $email, string $password): User
	{
		$password_setting = $this->auth_provider_repository->find_by_provider(AuthProvider::PASSWORD);
		if ($password_setting === null || !$password_setting->is_enabled()) {
			throw new ForbiddenException('Authentication method is disabled');
		}

		$user = $this->user_repository->find_by_email(new Email($email));
		if ($user === null) {
			throw new UnauthorizedException('Invalid credentials');
		}

		if ($user->is_deleted() || !$user->is_active()) {
			throw new ForbiddenException('Invalid credentials');
		}

		$stored_password = $user->get_password();
		if ($stored_password === null || !$stored_password->verify($password)) {
			throw new UnauthorizedException('Invalid credentials');
		}

		if (empty($user->get_roles())) {
			throw new UnauthorizedException('Invalid credentials');
		}

		if (!$user->is_email_verified()) {
			throw new ForbiddenException('Email address not verified');
		}

		return $user;
	}
}
