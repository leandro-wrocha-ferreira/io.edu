<?php

namespace app\domain\identity\repositories;

use app\domain\identity\MagicLinkToken;
use DateTime;

/**
 * Repository interface for MagicLinkToken persistence.
 */
interface MagicLinkTokenRepositoryInterface
{
	/**
	 * Find a magic link token by its SHA-256 hash.
	 *
	 * @param string $token_hash SHA-256 token hash
	 * @return MagicLinkToken|null
	 */
	public function find_by_token_hash(string $token_hash): ?MagicLinkToken;

	/**
	 * Find the most recently created magic link token for a given email.
	 *
	 * @param string $email User email address
	 * @return MagicLinkToken|null
	 */
	public function find_latest_by_email(string $email): ?MagicLinkToken;

	/**
	 * Invalidate all active (unused) magic link tokens for an email address.
	 *
	 * @param string $email User email address
	 * @param DateTime|null $used_at Invalidation timestamp (defaults to now)
	 * @return void
	 */
	public function invalidate_active_by_email(string $email, ?DateTime $used_at = null): void;

	/**
	 * Persist (insert or update) a magic link token.
	 *
	 * @param MagicLinkToken $token Magic link token entity
	 * @return MagicLinkToken
	 */
	public function save(MagicLinkToken $token): MagicLinkToken;
}
