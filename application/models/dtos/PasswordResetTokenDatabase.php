<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw password_reset_tokens record.
 */
final class PasswordResetTokenDatabase
{
	public int $id;
	public int $user_id;
	public string $token_hash;
	public DateTime $expires_at;
	public ?DateTime $used_at;
	public DateTime $created_at;
	public ?DateTime $updated_at;

	/**
	 * Constructor.
	 *
	 * @param array{id: int|string, user_id: int|string, token_hash: string, expires_at: string, used_at?: ?string, created_at?: ?string, updated_at?: ?string} $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->user_id = (int) $data['user_id'];
		$this->token_hash = (string) $data['token_hash'];
		$this->expires_at = new DateTime((string) $data['expires_at']);
		$this->used_at = !empty($data['used_at']) ? new DateTime((string) $data['used_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
