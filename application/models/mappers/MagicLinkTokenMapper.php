<?php

namespace app\models\mappers;

use app\domain\identity\MagicLinkToken;
use app\domain\identity\value_objects\Email;
use app\models\dtos\MagicLinkTokenDatabase;

/**
 * Mapper translating between MagicLinkTokenDatabase DTOs and MagicLinkToken entities.
 */
class MagicLinkTokenMapper
{
	/**
	 * Convert a Database DTO into a MagicLinkToken domain entity.
	 *
	 * @param MagicLinkTokenDatabase $row Database row DTO
	 * @return MagicLinkToken
	 */
	public static function to_entity(MagicLinkTokenDatabase $row): MagicLinkToken
	{
		return MagicLinkToken::create(
			new Email($row->email),
			$row->token_hash,
			$row->expires_at,
			$row->id,
			$row->used_at,
			$row->requested_ip,
			$row->user_agent,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at
		);
	}

	/**
	 * Map a MagicLinkToken entity to a database insert payload.
	 *
	 * @param MagicLinkToken $token Domain entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(MagicLinkToken $token): array
	{
		return [
			'email' => (string) $token->get_email(),
			'token_hash' => $token->get_token_hash(),
			'expires_at' => $token->get_expires_at()->format('Y-m-d H:i:s'),
			'used_at' => $token->get_used_at() ? $token->get_used_at()->format('Y-m-d H:i:s') : null,
			'requested_ip' => $token->get_requested_ip(),
			'user_agent' => $token->get_user_agent(),
		];
	}

	/**
	 * Map a MagicLinkToken entity to a database update payload.
	 *
	 * @param MagicLinkToken $token Domain entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(MagicLinkToken $token): array
	{
		return [
			'used_at' => $token->get_used_at() ? $token->get_used_at()->format('Y-m-d H:i:s') : null,
			'deleted_at' => $token->get_deleted_at() ? $token->get_deleted_at()->format('Y-m-d H:i:s') : null,
		];
	}
}
