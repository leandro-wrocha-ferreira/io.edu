<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw auth_provider_settings table row.
 */
final class AuthProviderSettingDatabase
{
	public int $id;
	public string $provider;
	public int $is_enabled;
	public ?string $client_id;
	public ?string $client_secret_encrypted;
	public ?string $tenant_id;
	public int $allow_auto_register;
	public ?string $settings_json;
	public ?int $updated_by;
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
		$this->provider = (string) $data['provider'];
		$this->is_enabled = !empty($data['is_enabled']) ? 1 : 0;
		$this->client_id = isset($data['client_id']) && $data['client_id'] !== '' ? (string) $data['client_id'] : null;
		$this->client_secret_encrypted = isset($data['client_secret_encrypted']) && $data['client_secret_encrypted'] !== '' ? (string) $data['client_secret_encrypted'] : null;
		$this->tenant_id = isset($data['tenant_id']) && $data['tenant_id'] !== '' ? (string) $data['tenant_id'] : null;
		$this->allow_auto_register = !empty($data['allow_auto_register']) ? 1 : 0;
		$this->settings_json = isset($data['settings_json']) && $data['settings_json'] !== '' ? (string) $data['settings_json'] : null;
		$this->updated_by = isset($data['updated_by']) && $data['updated_by'] !== null ? (int) $data['updated_by'] : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
