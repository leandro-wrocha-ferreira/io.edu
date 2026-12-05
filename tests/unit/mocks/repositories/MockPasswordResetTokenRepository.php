<?php

namespace tests\unit\mocks\repositories;

use app\domain\identity\PasswordResetToken;
use app\domain\identity\repositories\PasswordResetTokenRepositoryInterface;
use DateTime;

/**
 * In-memory mock repository for PasswordResetToken unit tests.
 */
class MockPasswordResetTokenRepository implements PasswordResetTokenRepositoryInterface
{
	/** @var array<int, PasswordResetToken> */
	private array $tokens = [];

	private int $next_id = 1;

	/**
	 * Persist a new password reset token.
	 *
	 * @param PasswordResetToken $token Password reset token entity
	 * @return PasswordResetToken
	 */
	public function create(PasswordResetToken $token): PasswordResetToken
	{
		$id = $this->next_id++;
		$persisted = PasswordResetToken::create(
			$token->get_user_id(),
			$token->get_token_hash(),
			$token->get_expires_at(),
			$id,
			$token->get_used_at(),
			$token->get_created_at(),
			$token->get_updated_at()
		);

		$this->tokens[$id] = $persisted;

		return $persisted;
	}

	/**
	 * Find a password reset token by its SHA-256 hash.
	 *
	 * @param string $token_hash SHA-256 token hash
	 * @return PasswordResetToken|null
	 */
	public function find_by_token_hash(string $token_hash): ?PasswordResetToken
	{
		foreach ($this->tokens as $token) {
			if ($token->get_token_hash() === $token_hash) {
				return $token;
			}
		}

		return null;
	}

	/**
	 * Mark a password reset token as used.
	 *
	 * @param PasswordResetToken $token Password reset token entity
	 * @return void
	 */
	public function mark_as_used(PasswordResetToken $token): void
	{
		$token_id = $token->get_id();
		if ($token_id !== null && isset($this->tokens[$token_id])) {
			$this->tokens[$token_id]->mark_as_used($token->get_used_at());
		}
	}

	/**
	 * Invalidate all pending (unused) password reset tokens for a user.
	 *
	 * @param int $user_id User ID
	 * @param DateTime|null $used_at Invalidation timestamp (defaults to now)
	 * @return void
	 */
	public function invalidate_pending_by_user_id(int $user_id, ?DateTime $used_at = null): void
	{
		$timestamp = $used_at ?? new DateTime();

		foreach ($this->tokens as $token) {
			if ($token->get_user_id() === $user_id && !$token->is_used()) {
				$token->mark_as_used($timestamp);
			}
		}
	}

	/**
	 * Helper to retrieve all stored tokens for assertions.
	 *
	 * @return array<int, PasswordResetToken>
	 */
	public function all(): array
	{
		return array_values($this->tokens);
	}
}
