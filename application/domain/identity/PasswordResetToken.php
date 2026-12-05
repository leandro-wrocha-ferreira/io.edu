<?php

namespace app\domain\identity;

use DateTime;

/**
 * Entity representing a user password reset token.
 */
final class PasswordResetToken
{
	/**
	 * Token record ID.
	 *
	 * @var int|null
	 */
	private ?int $id = null;

	/**
	 * User ID.
	 *
	 * @var int
	 */
	private int $user_id;

	/**
	 * SHA-256 hash of the plain reset token.
	 *
	 * @var string
	 */
	private string $token_hash;

	/**
	 * Expiration timestamp.
	 *
	 * @var DateTime
	 */
	private DateTime $expires_at;

	/**
	 * Timestamp when the token was used.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $used_at = null;

	/**
	 * Creation timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $created_at = null;

	/**
	 * Update timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $updated_at = null;

	/**
	 * Create a PasswordResetToken entity.
	 *
	 * @param int $user_id User ID
	 * @param string $token_hash SHA-256 token hash
	 * @param DateTime $expires_at Expiration timestamp
	 * @param int|null $id Token ID
	 * @param DateTime|null $used_at Usage timestamp
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 */
	public static function create(
		int $user_id,
		string $token_hash,
		DateTime $expires_at,
		?int $id = null,
		?DateTime $used_at = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		$token = new self();
		$token->id = $id;
		$token->user_id = $user_id;
		$token->token_hash = $token_hash;
		$token->expires_at = $expires_at;
		$token->used_at = $used_at;
		$token->created_at = $created_at ?? new DateTime();
		$token->updated_at = $updated_at;

		return $token;
	}

	/**
	 * Get token ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get user ID.
	 *
	 * @return int
	 */
	public function get_user_id(): int
	{
		return $this->user_id;
	}

	/**
	 * Get SHA-256 token hash.
	 *
	 * @return string
	 */
	public function get_token_hash(): string
	{
		return $this->token_hash;
	}

	/**
	 * Get expiration timestamp.
	 *
	 * @return DateTime
	 */
	public function get_expires_at(): DateTime
	{
		return $this->expires_at;
	}

	/**
	 * Get usage timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_used_at(): ?DateTime
	{
		return $this->used_at;
	}

	/**
	 * Get creation timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	/**
	 * Get update timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}

	/**
	 * Check whether the token has already been used.
	 *
	 * @return bool
	 */
	public function is_used(): bool
	{
		return $this->used_at !== null;
	}

	/**
	 * Check whether the token is expired at the given reference time.
	 *
	 * @param DateTime|null $now Reference timestamp (defaults to now)
	 * @return bool
	 */
	public function is_expired(?DateTime $now = null): bool
	{
		$reference = $now ?? new DateTime();
		return $this->expires_at <= $reference;
	}

	/**
	 * Check whether the token is valid (unused and not expired).
	 *
	 * @param DateTime|null $now Reference timestamp (defaults to now)
	 * @return bool
	 */
	public function is_valid(?DateTime $now = null): bool
	{
		return !$this->is_used() && !$this->is_expired($now);
	}

	/**
	 * Mark token as used.
	 *
	 * @param DateTime|null $now Usage timestamp (defaults to now)
	 * @return void
	 */
	public function mark_as_used(?DateTime $now = null): void
	{
		$this->used_at = $now ?? new DateTime();
	}
}
