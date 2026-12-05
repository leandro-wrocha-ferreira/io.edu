<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\identity\AuthProviderSetting;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;
use app\models\dtos\AuthProviderSettingDatabase;
use app\models\mappers\AuthProviderSettingMapper;

/**
 * Model implementing AuthProviderSettingRepositoryInterface over auth_provider_settings.
 */
class Auth_provider_setting_model extends MY_Model implements AuthProviderSettingRepositoryInterface
{
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'auth_provider_settings';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * List all non-deleted authentication provider settings in canonical order.
	 *
	 * @return array<AuthProviderSetting>
	 */
	public function find_all(): array
	{
		$rows = $this->db->where('deleted_at IS NULL', null, false)
			->order_by('id', 'ASC')
			->get($this->table)
			->result_array();

		return AuthProviderSettingMapper::to_entities($rows);
	}

	/**
	 * Find a provider setting by provider slug.
	 *
	 * @param string $provider Provider slug
	 * @return AuthProviderSetting|null
	 */
	public function find_by_provider(string $provider): ?AuthProviderSetting
	{
		$row = $this->db->where('provider', strtolower(trim($provider)))
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if ($row === null) {
			return null;
		}

		return AuthProviderSettingMapper::to_entity(new AuthProviderSettingDatabase($row));
	}

	/**
	 * List all enabled and non-deleted authentication provider settings.
	 *
	 * @return array<AuthProviderSetting>
	 */
	public function find_enabled_providers(): array
	{
		$rows = $this->db->where('is_enabled', 1)
			->where('deleted_at IS NULL', null, false)
			->order_by('id', 'ASC')
			->get($this->table)
			->result_array();

		return AuthProviderSettingMapper::to_entities($rows);
	}

	/**
	 * Persist (insert or update) an authentication provider setting.
	 *
	 * @param AuthProviderSetting $setting Setting entity to persist
	 * @return AuthProviderSetting
	 */
	public function save(AuthProviderSetting $setting): AuthProviderSetting
	{
		if ($setting->get_id() === null) {
			$existing = $this->find_by_provider((string) $setting->get_provider());
			if ($existing !== null) {
				$data = AuthProviderSettingMapper::to_database_update($setting);
				$this->update($data, [$this->primary_key => $existing->get_id()]);
				$row = $this->db->where($this->primary_key, $existing->get_id())
					->get($this->table)
					->row_array();

				return AuthProviderSettingMapper::to_entity(new AuthProviderSettingDatabase($row));
			}

			$data = AuthProviderSettingMapper::to_database_create($setting);
			$insert_id = (int) $this->insert($data);
			$row = $this->db->where($this->primary_key, $insert_id)
				->get($this->table)
				->row_array();

			return AuthProviderSettingMapper::to_entity(new AuthProviderSettingDatabase($row));
		}

		$data = AuthProviderSettingMapper::to_database_update($setting);
		$this->update($data, [$this->primary_key => $setting->get_id()]);

		$row = $this->db->where($this->primary_key, $setting->get_id())
			->get($this->table)
			->row_array();

		return AuthProviderSettingMapper::to_entity(new AuthProviderSettingDatabase($row));
	}
}
