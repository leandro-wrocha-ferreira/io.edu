<?php

namespace app\models\mappers;

use app\domain\identity\PasswordResetToken;
use app\models\dtos\PasswordResetTokenDatabase;

/**
 * Mapper for converting between PasswordResetTokenDatabase DTOs and PasswordResetToken entities.
 */
class PasswordResetTokenMapper
{
	/**
	 * Convert a database DTO into a PasswordResetToken domain entity.
	 *
	 * @param PasswordResetTokenDatabase $row Raw database row DTO
	 * @return PasswordResetToken
	 */
	public static function to_entity(PasswordResetTokenDatabase $row): PasswordResetToken
	{
		return PasswordResetToken::create(
			$row->user_id,
			$row->token_hash,
			$row->expires_at,
			$row->id,
			$row->used_at,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Map a PasswordResetToken entity to a database array for record creation.
	 *
	 * @param PasswordResetToken $token Password reset token entity
	 * @return array<string, mixed> Raw database columns map
	 */
	public static function to_database_create(PasswordResetToken $token): array
	{
		return [
			'user_id' => $token->get_user_id(),
			'token_hash' => $token->get_token_hash(),
			'expires_at' => $token->get_expires_at()->format('Y-m-d H:i:s'),
			'used_at' => $token->get_used_at() ? $token->get_used_at()->format('Y-m-d H:i:s') : null,
		];
	}
}
