<?php

namespace app\usecases\identity;

use app\domain\exceptions\NotFoundException;
use app\domain\identity\Role;
use app\domain\identity\repositories\RoleRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;

/**
 * Use case for listing all roles assigned to a user.
 */
class ListUserRolesUseCase
{
	/** @var UserRepositoryInterface */
	private UserRepositoryInterface $user_repository;

	/** @var RoleRepositoryInterface */
	private RoleRepositoryInterface $role_repository;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface $user_repository
	 * @param RoleRepositoryInterface $role_repository
	 */
	public function __construct(
		UserRepositoryInterface $user_repository,
		RoleRepositoryInterface $role_repository
	)
	{
		$this->user_repository = $user_repository;
		$this->role_repository = $role_repository;
	}

	/**
	 * Execute the use case.
	 *
	 * @param int $user_id User ID
	 * @return array<Role> List of Role entities assigned to the user
	 * @throws NotFoundException When user is not found
	 */
	public function execute(int $user_id): array
	{
		$user = $this->user_repository->find_by_id($user_id);
		if ($user === null) {
			throw new NotFoundException("User not found");
		}

		$roles = [];
		foreach ($user->get_roles() as $role_slug) {
			$role = $this->role_repository->find_by_slug($role_slug);
			if ($role !== null) {
				$roles[] = $role;
			}
		}

		return $roles;
	}
}
