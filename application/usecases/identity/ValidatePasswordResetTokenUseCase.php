<?php

namespace app\usecases\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\PasswordResetToken;
use app\domain\identity\repositories\PasswordResetTokenRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;

/**
 * Use case for validating a password reset token before rendering the reset form.
 */
class ValidatePasswordResetTokenUseCase
{
	private PasswordResetTokenRepositoryInterface $token_repository;
	private UserRepositoryInterface $user_repository;

	/**
	 * Constructor.
	 *
	 * @param PasswordResetTokenRepositoryInterface $token_repository Password reset token repository
	 * @param UserRepositoryInterface $user_repository User repository
	 */
	public function __construct(
		PasswordResetTokenRepositoryInterface $token_repository,
		UserRepositoryInterface $user_repository
	)
	{
		$this->token_repository = $token_repository;
		$this->user_repository = $user_repository;
	}

	/**
	 * Validate a plain password reset token and verify the associated user is eligible.
	 *
	 * @param string $plain_token Plain reset token from URL
	 * @return PasswordResetToken
	 * @throws ValidationException When token is missing, invalid, expired, used, or user is inactive/deleted
	 */
	public function execute(string $plain_token): PasswordResetToken
	{
		$trimmed_token = trim($plain_token);
		if ($trimmed_token === '') {
			throw new ValidationException('Password reset token is invalid or has expired');
		}

		$token_hash = hash('sha256', $trimmed_token);
		$token = $this->token_repository->find_by_token_hash($token_hash);

		if ($token === null || !$token->is_valid()) {
			throw new ValidationException('Password reset token is invalid or has expired');
		}

		$user = $this->user_repository->find_by_id($token->get_user_id());
		if ($user === null || $user->is_deleted() || !$user->is_active()) {
			throw new ValidationException('Password reset token is invalid or has expired');
		}

		return $token;
	}
}
