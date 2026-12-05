<?php

namespace app\domain\identity\repositories;

use app\domain\identity\EmailVerificationToken;
use DateTime;

/**
 * Repository interface for user email verification token persistence.
 */
interface EmailVerificationRepositoryInterface
{
	/**
	 * Persist a new email verification token.
	 *
	 * @param EmailVerificationToken $token Token entity to create
	 * @return EmailVerificationToken
	 */
	public function create(EmailVerificationToken $token): EmailVerificationToken;

	/**
	 * Find a verification token by its SHA-256 hash.
	 *
	 * @param string $token_hash SHA-256 token hash
	 * @return EmailVerificationToken|null
	 */
	public function find_by_token_hash(string $token_hash): ?EmailVerificationToken;

	/**
	 * Find the most recent pending (unused) verification token for a user.
	 *
	 * @param int $user_id User ID
	 * @return EmailVerificationToken|null
	 */
	public function find_latest_pending_by_user_id(int $user_id): ?EmailVerificationToken;

	/**
	 * Invalidate all pending (unused) verification tokens for a user.
	 *
	 * @param int $user_id User ID
	 * @param DateTime $used_at Timestamp when invalidated
	 * @return void
	 */
	public function invalidate_pending_by_user_id(int $user_id, DateTime $used_at): void;

	/**
	 * Mark a specific verification token as used.
	 *
	 * @param int $token_id Token record ID
	 * @param DateTime $used_at Usage timestamp
	 * @return void
	 */
	public function mark_as_used(int $token_id, DateTime $used_at): void;
}
