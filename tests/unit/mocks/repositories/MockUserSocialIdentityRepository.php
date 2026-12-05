<?php

namespace tests\unit\mocks\repositories;

use app\domain\identity\repositories\UserSocialIdentityRepositoryInterface;
use app\domain\identity\UserSocialIdentity;

/**
 * In-memory mock repository for UserSocialIdentity Use Cases testing.
 */
class MockUserSocialIdentityRepository implements UserSocialIdentityRepositoryInterface
{
	/** @var array<int, UserSocialIdentity> */
	private array $identities = [];

	/** @var int */
	private int $next_id = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_and_subject(string $provider, string $provider_user_id): ?UserSocialIdentity
	{
		$normalized_provider = strtolower(trim($provider));
		$trimmed_subject = trim($provider_user_id);

		foreach ($this->identities as $identity) {
			if (
				(string) $identity->get_provider() === $normalized_provider
				&& $identity->get_provider_user_id() === $trimmed_subject
				&& $identity->get_deleted_at() === null
			) {
				return $identity;
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_user_and_provider(int $user_id, string $provider): ?UserSocialIdentity
	{
		$normalized_provider = strtolower(trim($provider));

		foreach ($this->identities as $identity) {
			if (
				$identity->get_user_id() === $user_id
				&& (string) $identity->get_provider() === $normalized_provider
				&& $identity->get_deleted_at() === null
			) {
				return $identity;
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(UserSocialIdentity $identity): UserSocialIdentity
	{
		if ($identity->get_id() === null) {
			$persisted = UserSocialIdentity::create(
				$identity->get_user_id(),
				$identity->get_provider(),
				$identity->get_provider_user_id(),
				$identity->get_provider_email(),
				$identity->get_last_login_at(),
				$this->next_id++,
				$identity->get_created_at(),
				$identity->get_updated_at(),
				$identity->get_deleted_at()
			);
			$this->identities[$persisted->get_id()] = $persisted;
			return $persisted;
		}

		$this->identities[$identity->get_id()] = $identity;
		return $identity;
	}
}
