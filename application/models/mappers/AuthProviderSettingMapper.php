<?php

namespace app\models\mappers;

use app\domain\identity\AuthProviderSetting;
use app\models\dtos\AuthProviderSettingDatabase;

/**
 * Mapper translating between AuthProviderSettingDatabase DTOs and AuthProviderSetting entities.
 */
class AuthProviderSettingMapper
{
	/**
	 * Convert a Database DTO into an AuthProviderSetting domain entity.
	 *
	 * @param AuthProviderSettingDatabase $row Database row DTO
	 * @return AuthProviderSetting
	 */
	public static function to_entity(AuthProviderSettingDatabase $row): AuthProviderSetting
	{
		$settings = [];
		if ($row->settings_json !== null) {
			$decoded = json_decode($row->settings_json, true);
			if (is_array($decoded)) {
				$settings = $decoded;
			}
		}

		return AuthProviderSetting::create(
			$row->provider,
			(bool) $row->is_enabled,
			$row->client_id,
			$row->client_secret_encrypted,
			$row->tenant_id,
			(bool) $row->allow_auto_register,
			$settings,
			$row->updated_by,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at
		);
	}

	/**
	 * Convert an array of raw database rows into AuthProviderSetting entities.
	 *
	 * @param array<int, array<string, mixed>> $rows Raw database rows
	 * @return array<AuthProviderSetting>
	 */
	public static function to_entities(array $rows): array
	{
		if (empty($rows)) {
			return [];
		}

		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new AuthProviderSettingDatabase($row));
		}

		return $entities;
	}

	/**
	 * Map an AuthProviderSetting entity to a database insert payload.
	 *
	 * @param AuthProviderSetting $setting Domain entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(AuthProviderSetting $setting): array
	{
		return [
			'provider' => (string) $setting->get_provider(),
			'is_enabled' => $setting->is_enabled() ? 1 : 0,
			'client_id' => $setting->get_client_id(),
			'client_secret_encrypted' => $setting->get_client_secret_encrypted(),
			'tenant_id' => $setting->get_tenant_id(),
			'allow_auto_register' => $setting->allows_auto_register() ? 1 : 0,
			'settings_json' => $setting->get_settings_json(),
			'updated_by' => $setting->get_updated_by(),
		];
	}

	/**
	 * Map an AuthProviderSetting entity to a database update payload.
	 *
	 * @param AuthProviderSetting $setting Domain entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(AuthProviderSetting $setting): array
	{
		return [
			'is_enabled' => $setting->is_enabled() ? 1 : 0,
			'client_id' => $setting->get_client_id(),
			'client_secret_encrypted' => $setting->get_client_secret_encrypted(),
			'tenant_id' => $setting->get_tenant_id(),
			'allow_auto_register' => $setting->allows_auto_register() ? 1 : 0,
			'settings_json' => $setting->get_settings_json(),
			'updated_by' => $setting->get_updated_by(),
			'deleted_at' => $setting->get_deleted_at() ? $setting->get_deleted_at()->format('Y-m-d H:i:s') : null,
		];
	}
}
