<?php

namespace tests\unit\mocks\repositories;

use app\domain\identity\EmailVerificationToken;
use app\domain\identity\repositories\EmailVerificationRepositoryInterface;
use DateTime;

/**
 * In-memory mock repository for EmailVerificationToken unit tests.
 */
class MockEmailVerificationRepository implements EmailVerificationRepositoryInterface
{
	/** @var array<int, EmailVerificationToken> */
	private array $tokens = [];

	private int $next_id = 1;

	/**
	 * Persist a new email verification token.
	 *
	 * @param EmailVerificationToken $token Token entity
	 * @return EmailVerificationToken
	 */
	public function create(EmailVerificationToken $token): EmailVerificationToken
	{
		$id = $this->next_id++;
		$persisted = EmailVerificationToken::create(
			$token->get_user_id(),
			$token->get_token_hash(),
			$token->get_expires_at(),
			$id,
			$token->get_used_at(),
			$token->get_created_at()
		);

		$this->tokens[$id] = $persisted;

		return $persisted;
	}

	/**
	 * Find a verification token by its SHA-256 hash.
	 *
	 * @param string $token_hash SHA-256 token hash
	 * @return EmailVerificationToken|null
	 */
	public function find_by_token_hash(string $token_hash): ?EmailVerificationToken
	{
		foreach ($this->tokens as $token) {
			if ($token->get_token_hash() === $token_hash) {
				return $token;
			}
		}

		return null;
	}

	/**
	 * Find the latest pending (unused) verification token for a user.
	 *
	 * @param int $user_id User ID
	 * @return EmailVerificationToken|null
	 */
	public function find_latest_pending_by_user_id(int $user_id): ?EmailVerificationToken
	{
		$latest = null;
		foreach ($this->tokens as $token) {
			if ($token->get_user_id() === $user_id && !$token->is_used()) {
				$latest = $token;
			}
		}

		return $latest;
	}

	/**
	 * Invalidate all pending verification tokens for a user.
	 *
	 * @param int $user_id User ID
	 * @param DateTime $used_at Timestamp when invalidated
	 * @return void
	 */
	public function invalidate_pending_by_user_id(int $user_id, DateTime $used_at): void
	{
		foreach ($this->tokens as $token) {
			if ($token->get_user_id() === $user_id && !$token->is_used()) {
				$token->mark_as_used($used_at);
			}
		}
	}

	/**
	 * Mark a specific verification token as used.
	 *
	 * @param int $token_id Token ID
	 * @param DateTime $used_at Usage timestamp
	 * @return void
	 */
	public function mark_as_used(int $token_id, DateTime $used_at): void
	{
		if (isset($this->tokens[$token_id])) {
			$this->tokens[$token_id]->mark_as_used($used_at);
		}
	}
}
