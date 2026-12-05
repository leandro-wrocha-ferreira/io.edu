<?php

namespace app\usecases\identity;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\repositories\EmailVerificationRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\User;
use app\infrastructure\database\TransactionInterface;
use DateTime;

/**
 * Use case for confirming a user's email address via verification token.
 */
class ConfirmEmailUseCase
{
	private UserRepositoryInterface $user_repository;
	private EmailVerificationRepositoryInterface $email_verification_repository;
	private TransactionInterface $transaction;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param EmailVerificationRepositoryInterface $email_verification_repository Email verification repository
	 * @param TransactionInterface $transaction Transaction manager
	 */
	public function __construct(
		UserRepositoryInterface $user_repository,
		EmailVerificationRepositoryInterface $email_verification_repository,
		TransactionInterface $transaction
	)
	{
		$this->user_repository = $user_repository;
		$this->email_verification_repository = $email_verification_repository;
		$this->transaction = $transaction;
	}

	/**
	 * Validate the verification token and mark the user's email as verified.
	 *
	 * @param string $plain_token Plain hexadecimal verification token
	 * @return User Verified user entity
	 * @throws ValidationException When token is invalid, already used, or expired
	 * @throws NotFoundException When the associated user does not exist
	 */
	public function execute(string $plain_token): User
	{
		$trimmed = trim($plain_token);
		if (strlen($trimmed) !== 64 || !ctype_xdigit($trimmed)) {
			throw new ValidationException('Invalid email verification token');
		}

		$token_hash = hash('sha256', $trimmed);
		$token = $this->email_verification_repository->find_by_token_hash($token_hash);

		if ($token === null) {
			throw new ValidationException('Invalid email verification token');
		}

		if ($token->is_used()) {
			throw new ValidationException('Email verification token already used');
		}

		if ($token->is_expired()) {
			throw new ValidationException('Email verification token expired');
		}

		$user = $this->user_repository->find_by_id($token->get_user_id());
		if ($user === null || $user->is_deleted()) {
			throw new NotFoundException('User not found');
		}

		return $this->transaction->run(function () use ($token, $user): User {
			$now = new DateTime();
			$this->email_verification_repository->mark_as_used((int) $token->get_id(), $now);
			$user->mark_email_verified($now);

			return $this->user_repository->save($user);
		});
	}
}
