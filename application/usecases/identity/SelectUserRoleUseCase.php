<?php

namespace app\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\identity\User;
use app\domain\identity\repositories\UserRepositoryInterface;

/**
 * Use case for validating and selecting an active role context for a user.
 */
class SelectUserRoleUseCase
{
	/** @var UserRepositoryInterface */
	private UserRepositoryInterface $user_repository;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface $user_repository
	 */
	public function __construct(UserRepositoryInterface $user_repository)
	{
		$this->user_repository = $user_repository;
	}

	/**
	 * Execute role context selection.
	 *
	 * @param int $user_id User ID
	 * @param string $role_slug Selected role slug
	 * @return User User entity with the selected active role
	 * @throws NotFoundException When user is not found
	 * @throws ForbiddenException When user is inactive, deleted, or does not own the requested role
	 */
	public function execute(int $user_id, string $role_slug): User
	{
		$user = $this->user_repository->find_by_id($user_id);
		if ($user === null) {
			throw new NotFoundException("User not found");
		}

		if ($user->is_deleted() || !$user->is_active()) {
			throw new ForbiddenException("Access forbidden");
		}

		if (!$user->has_role($role_slug)) {
			throw new ForbiddenException("Access forbidden");
		}

		$user->set_role($role_slug);

		return $user;
	}
}
