<?php

namespace app\domain\identity\repositories;

use app\domain\identity\PasswordResetToken;
use DateTime;

/**
 * Repository interface for password reset token persistence.
 */
interface PasswordResetTokenRepositoryInterface
{
	/**
	 * Persist a new password reset token.
	 *
	 * @param PasswordResetToken $token Password reset token entity
	 * @return PasswordResetToken
	 */
	public function create(PasswordResetToken $token): PasswordResetToken;

	/**
	 * Find a password reset token by its SHA-256 hash.
	 *
	 * @param string $token_hash SHA-256 token hash
	 * @return PasswordResetToken|null
	 */
	public function find_by_token_hash(string $token_hash): ?PasswordResetToken;

	/**
	 * Mark a password reset token as used.
	 *
	 * @param PasswordResetToken $token Password reset token entity
	 * @return void
	 */
	public function mark_as_used(PasswordResetToken $token): void;

	/**
	 * Invalidate all pending (unused) password reset tokens for a user.
	 *
	 * @param int $user_id User ID
	 * @param DateTime|null $used_at Invalidation timestamp (defaults to now)
	 * @return void
	 */
	public function invalidate_pending_by_user_id(int $user_id, ?DateTime $used_at = null): void;
}
