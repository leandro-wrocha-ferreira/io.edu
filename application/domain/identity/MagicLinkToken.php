<?php

namespace app\domain\identity;

use app\domain\identity\value_objects\Email;
use DateTime;

/**
 * Entity representing a one-time passwordless magic link authentication token.
 */
final class MagicLinkToken
{
	private ?int $id = null;
	private Email $email;
	private string $token_hash;
	private DateTime $expires_at;
	private ?DateTime $used_at = null;
	private ?string $requested_ip = null;
	private ?string $user_agent = null;
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;
	private ?DateTime $deleted_at = null;

	/**
	 * Create a MagicLinkToken domain entity.
	 *
	 * @param Email $email Target user email
	 * @param string $token_hash SHA-256 hash of plain random token
	 * @param DateTime $expires_at Expiration timestamp
	 * @param int|null $id Record ID
	 * @param DateTime|null $used_at Usage timestamp
	 * @param string|null $requested_ip Client IP address at request time
	 * @param string|null $user_agent Client User-Agent at request time
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Soft delete timestamp
	 * @return self
	 */
	public static function create(
		Email $email,
		string $token_hash,
		DateTime $expires_at,
		?int $id = null,
		?DateTime $used_at = null,
		?string $requested_ip = null,
		?string $user_agent = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null
	): self
	{
		$token = new self();
		$token->id = $id;
		$token->email = $email;
		$token->token_hash = $token_hash;
		$token->expires_at = $expires_at;
		$token->used_at = $used_at;
		$token->requested_ip = $requested_ip !== null && trim($requested_ip) !== '' ? substr(trim($requested_ip), 0, 45) : null;
		$token->user_agent = $user_agent !== null && trim($user_agent) !== '' ? substr(trim($user_agent), 0, 255) : null;
		$token->created_at = $created_at ?? new DateTime();
		$token->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$token->deleted_at = $deleted_at;

		return $token;
	}

	/**
	 * Check whether the token is expired at the reference timestamp.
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
	 * Check whether the token has already been used or invalidated.
	 *
	 * @return bool
	 */
	public function is_used(): bool
	{
		return $this->used_at !== null;
	}

	/**
	 * Mark the token as used.
	 *
	 * @param DateTime|null $used_at Usage timestamp (defaults to now)
	 * @return void
	 */
	public function mark_used(?DateTime $used_at = null): void
	{
		$this->used_at = $used_at ?? new DateTime();
	}

	/**
	 * Get record ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get email Value Object.
	 *
	 * @return Email
	 */
	public function get_email(): Email
	{
		return $this->email;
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
	 * Get requester IP address.
	 *
	 * @return string|null
	 */
	public function get_requested_ip(): ?string
	{
		return $this->requested_ip;
	}

	/**
	 * Get requester User-Agent string.
	 *
	 * @return string|null
	 */
	public function get_user_agent(): ?string
	{
		return $this->user_agent;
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
	 * Get soft delete timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}
}
