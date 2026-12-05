<?php

namespace tests\unit\mocks\repositories;

use app\domain\identity\MagicLinkToken;
use app\domain\identity\repositories\MagicLinkTokenRepositoryInterface;
use DateTime;

/**
 * In-memory mock repository for MagicLinkToken Use Cases testing.
 */
class MockMagicLinkTokenRepository implements MagicLinkTokenRepositoryInterface
{
	/** @var array<int, MagicLinkToken> */
	private array $tokens = [];

	/** @var int */
	private int $next_id = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_token_hash(string $token_hash): ?MagicLinkToken
	{
		foreach ($this->tokens as $token) {
			if ($token->get_token_hash() === $token_hash && $token->get_deleted_at() === null) {
				return $token;
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_latest_by_email(string $email): ?MagicLinkToken
	{
		$normalized = strtolower(trim($email));
		$latest = null;

		foreach ($this->tokens as $token) {
			if ((string) $token->get_email() !== $normalized || $token->get_deleted_at() !== null) {
				continue;
			}

			if ($latest === null || ($token->get_id() ?? 0) > ($latest->get_id() ?? 0)) {
				$latest = $token;
			}
		}

		return $latest;
	}

	/**
	 * {@inheritDoc}
	 */
	public function invalidate_active_by_email(string $email, ?DateTime $used_at = null): void
	{
		$normalized = strtolower(trim($email));
		$timestamp = $used_at ?? new DateTime();

		foreach ($this->tokens as $token) {
			if ((string) $token->get_email() === $normalized && !$token->is_used() && $token->get_deleted_at() === null) {
				$token->mark_used($timestamp);
			}
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(MagicLinkToken $token): MagicLinkToken
	{
		if ($token->get_id() === null) {
			$persisted = MagicLinkToken::create(
				$token->get_email(),
				$token->get_token_hash(),
				$token->get_expires_at(),
				$this->next_id++,
				$token->get_used_at(),
				$token->get_requested_ip(),
				$token->get_user_agent(),
				$token->get_created_at(),
				$token->get_updated_at(),
				$token->get_deleted_at()
			);
			$this->tokens[$persisted->get_id()] = $persisted;
			return $persisted;
		}

		$this->tokens[$token->get_id()] = $token;
		return $token;
	}
}
