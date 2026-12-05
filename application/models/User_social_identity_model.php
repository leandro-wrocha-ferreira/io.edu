<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\identity\UserSocialIdentity;
use app\domain\identity\repositories\UserSocialIdentityRepositoryInterface;
use app\models\dtos\UserSocialIdentityDatabase;
use app\models\mappers\UserSocialIdentityMapper;

/**
 * Model implementing UserSocialIdentityRepositoryInterface over user_social_identities.
 */
class User_social_identity_model extends MY_Model implements UserSocialIdentityRepositoryInterface
{
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'user_social_identities';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Find a social identity by external provider and subject identifier.
	 *
	 * @param string $provider Provider slug
	 * @param string $provider_user_id External subject identifier
	 * @return UserSocialIdentity|null
	 */
	public function find_by_provider_and_subject(string $provider, string $provider_user_id): ?UserSocialIdentity
	{
		$row = $this->db->where('provider', strtolower(trim($provider)))
			->where('provider_user_id', trim($provider_user_id))
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if ($row === null) {
			return null;
		}

		return UserSocialIdentityMapper::to_entity(new UserSocialIdentityDatabase($row));
	}

	/**
	 * Find a social identity by internal user ID and provider slug.
	 *
	 * @param int $user_id Internal user ID
	 * @param string $provider Provider slug
	 * @return UserSocialIdentity|null
	 */
	public function find_by_user_and_provider(int $user_id, string $provider): ?UserSocialIdentity
	{
		$row = $this->db->where('user_id', $user_id)
			->where('provider', strtolower(trim($provider)))
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if ($row === null) {
			return null;
		}

		return UserSocialIdentityMapper::to_entity(new UserSocialIdentityDatabase($row));
	}

	/**
	 * Persist (insert or update) a user social identity.
	 *
	 * @param UserSocialIdentity $identity Social identity entity
	 * @return UserSocialIdentity
	 */
	public function save(UserSocialIdentity $identity): UserSocialIdentity
	{
		if ($identity->get_id() === null) {
			$data = UserSocialIdentityMapper::to_database_create($identity);
			$insert_id = (int) $this->insert($data);

			$row = $this->db->where($this->primary_key, $insert_id)
				->get($this->table)
				->row_array();

			return UserSocialIdentityMapper::to_entity(new UserSocialIdentityDatabase($row));
		}

		$data = UserSocialIdentityMapper::to_database_update($identity);
		$this->update($data, [$this->primary_key => $identity->get_id()]);

		$row = $this->db->where($this->primary_key, $identity->get_id())
			->get($this->table)
			->row_array();

		return UserSocialIdentityMapper::to_entity(new UserSocialIdentityDatabase($row));
	}
}
