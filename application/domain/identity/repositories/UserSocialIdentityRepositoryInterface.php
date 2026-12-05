<?php

namespace app\domain\identity\repositories;

use app\domain\identity\UserSocialIdentity;

/**
 * Repository interface for UserSocialIdentity persistence.
 */
interface UserSocialIdentityRepositoryInterface
{
	/**
	 * Find a social identity by external provider and subject identifier.
	 *
	 * @param string $provider Provider slug
	 * @param string $provider_user_id External provider user identifier
	 * @return UserSocialIdentity|null
	 */
	public function find_by_provider_and_subject(string $provider, string $provider_user_id): ?UserSocialIdentity;

	/**
	 * Find a social identity by internal user ID and provider slug.
	 *
	 * @param int $user_id Internal user ID
	 * @param string $provider Provider slug
	 * @return UserSocialIdentity|null
	 */
	public function find_by_user_and_provider(int $user_id, string $provider): ?UserSocialIdentity;

	/**
	 * Persist (insert or update) a user social identity.
	 *
	 * @param UserSocialIdentity $identity Social identity entity
	 * @return UserSocialIdentity
	 */
	public function save(UserSocialIdentity $identity): UserSocialIdentity;
}
