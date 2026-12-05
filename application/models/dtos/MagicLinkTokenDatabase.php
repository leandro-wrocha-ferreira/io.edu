<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw magic_link_tokens table row.
 */
final class MagicLinkTokenDatabase
{
	public int $id;
	public string $email;
	public string $token_hash;
	public DateTime $expires_at;
	public ?DateTime $used_at;
	public ?string $requested_ip;
	public ?string $user_agent;
	public DateTime $created_at;
	public ?DateTime $updated_at;
	public ?DateTime $deleted_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row array
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->email = (string) $data['email'];
		$this->token_hash = (string) $data['token_hash'];
		$this->expires_at = new DateTime((string) $data['expires_at']);
		$this->used_at = !empty($data['used_at']) ? new DateTime((string) $data['used_at']) : null;
		$this->requested_ip = isset($data['requested_ip']) && $data['requested_ip'] !== '' ? (string) $data['requested_ip'] : null;
		$this->user_agent = isset($data['user_agent']) && $data['user_agent'] !== '' ? (string) $data['user_agent'] : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
