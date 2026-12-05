<?php

namespace app\usecases\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\repositories\PasswordResetTokenRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\value_objects\Password;
use app\infrastructure\database\TransactionInterface;

/**
 * Use case for resetting a user password using a valid reset token.
 */
class ResetPasswordUseCase
{
	private PasswordResetTokenRepositoryInterface $token_repository;
	private UserRepositoryInterface $user_repository;
	private TransactionInterface $transaction;

	/**
	 * Constructor.
	 *
	 * @param PasswordResetTokenRepositoryInterface $token_repository Password reset token repository
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param TransactionInterface $transaction Transaction manager
	 */
	public function __construct(
		PasswordResetTokenRepositoryInterface $token_repository,
		UserRepositoryInterface $user_repository,
		TransactionInterface $transaction
	)
	{
		$this->token_repository = $token_repository;
		$this->user_repository = $user_repository;
		$this->transaction = $transaction;
	}

	/**
	 * Reset the user's password and invalidate the token and any other pending tokens.
	 *
	 * @param string $plain_token Plain reset token from URL
	 * @param string $new_password New plain text password
	 * @param string $password_confirmation Password confirmation
	 * @return void
	 * @throws ValidationException When token is invalid/expired, confirmation mismatches, or password is weak
	 */
	public function execute(
		string $plain_token,
		string $new_password,
		string $password_confirmation
	): void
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

		if ($new_password !== $password_confirmation) {
			throw new ValidationException('Password confirmation does not match');
		}

		$password_vo = Password::from_strong_plain_text($new_password);
		$user->change_password($password_vo);

		$this->transaction->run(function () use ($user, $token): void {
			$this->user_repository->save($user);

			$token->mark_as_used();
			$this->token_repository->mark_as_used($token);
			$this->token_repository->invalidate_pending_by_user_id((int) $user->get_id());
		});
	}
}
