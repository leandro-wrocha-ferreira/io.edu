<?php

namespace app\models\mappers;

use app\domain\identity\UserSocialIdentity;
use app\domain\identity\value_objects\Email;
use app\models\dtos\UserSocialIdentityDatabase;

/**
 * Mapper translating between UserSocialIdentityDatabase DTOs and UserSocialIdentity entities.
 */
class UserSocialIdentityMapper
{
	/**
	 * Convert a Database DTO into a UserSocialIdentity domain entity.
	 *
	 * @param UserSocialIdentityDatabase $row Database row DTO
	 * @return UserSocialIdentity
	 */
	public static function to_entity(UserSocialIdentityDatabase $row): UserSocialIdentity
	{
		return UserSocialIdentity::create(
			$row->user_id,
			$row->provider,
			$row->provider_user_id,
			new Email($row->provider_email),
			$row->last_login_at,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at
		);
	}

	/**
	 * Map a UserSocialIdentity entity to a database insert payload.
	 *
	 * @param UserSocialIdentity $identity Domain entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(UserSocialIdentity $identity): array
	{
		return [
			'user_id' => $identity->get_user_id(),
			'provider' => (string) $identity->get_provider(),
			'provider_user_id' => $identity->get_provider_user_id(),
			'provider_email' => (string) $identity->get_provider_email(),
			'last_login_at' => $identity->get_last_login_at() ? $identity->get_last_login_at()->format('Y-m-d H:i:s') : null,
		];
	}

	/**
	 * Map a UserSocialIdentity entity to a database update payload.
	 *
	 * @param UserSocialIdentity $identity Domain entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(UserSocialIdentity $identity): array
	{
		return [
			'provider_email' => (string) $identity->get_provider_email(),
			'last_login_at' => $identity->get_last_login_at() ? $identity->get_last_login_at()->format('Y-m-d H:i:s') : null,
			'deleted_at' => $identity->get_deleted_at() ? $identity->get_deleted_at()->format('Y-m-d H:i:s') : null,
		];
	}
}
