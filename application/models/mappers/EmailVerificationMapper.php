<?php

namespace app\models\mappers;

use app\domain\identity\EmailVerificationToken;
use app\models\dtos\EmailVerificationDatabase;

/**
 * Mapper for converting between raw database DTOs and EmailVerificationToken entities.
 */
class EmailVerificationMapper
{
	/**
	 * Convert a database DTO into an EmailVerificationToken domain entity.
	 *
	 * @param EmailVerificationDatabase $row Raw database row DTO
	 * @return EmailVerificationToken
	 */
	public static function to_entity(EmailVerificationDatabase $row): EmailVerificationToken
	{
		return EmailVerificationToken::create(
			$row->user_id,
			$row->token_hash,
			$row->expires_at,
			$row->id,
			$row->used_at,
			$row->created_at
		);
	}

	/**
	 * Map an EmailVerificationToken entity to a database array for record creation.
	 *
	 * @param EmailVerificationToken $token Token entity
	 * @return array<string, mixed> Raw database columns map
	 */
	public static function to_database_create(EmailVerificationToken $token): array
	{
		return [
			'user_id' => $token->get_user_id(),
			'token_hash' => $token->get_token_hash(),
			'expires_at' => $token->get_expires_at()->format('Y-m-d H:i:s'),
			'used_at' => $token->get_used_at() ? $token->get_used_at()->format('Y-m-d H:i:s') : null,
		];
	}
}
