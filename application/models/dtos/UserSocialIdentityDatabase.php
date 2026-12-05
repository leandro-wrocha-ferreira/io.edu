<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw user_social_identities table row.
 */
final class UserSocialIdentityDatabase
{
	public int $id;
	public int $user_id;
	public string $provider;
	public string $provider_user_id;
	public string $provider_email;
	public ?DateTime $last_login_at;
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
		$this->user_id = (int) $data['user_id'];
		$this->provider = (string) $data['provider'];
		$this->provider_user_id = (string) $data['provider_user_id'];
		$this->provider_email = (string) $data['provider_email'];
		$this->last_login_at = !empty($data['last_login_at']) ? new DateTime((string) $data['last_login_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
