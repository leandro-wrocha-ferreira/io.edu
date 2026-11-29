<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\NotFoundException;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\ListUserRolesUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockRoleRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Test suite for ListUserRolesUseCase.
 */
class ListUserRolesUseCaseTest extends TestCase
{
	/** @var MockUserRepository */
	private MockUserRepository $user_repository;

	/** @var MockRoleRepository */
	private MockRoleRepository $role_repository;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		$this->user_repository = new MockUserRepository();
		$this->role_repository = new MockRoleRepository();

		$this->role_repository->save(Role::create('Administrador', 'admin', 'Acesso administrativo'));
		$this->role_repository->save(Role::create('Estudante', 'student', 'Acesso ao portal do aluno'));
	}

	/**
	 * Test listing multiple roles assigned to a user.
	 *
	 * @return void
	 */
	public function test_list_multiple_roles_for_user(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'secret123', null, true, null, null, null, null, ['admin', 'student'])
		);

		$use_case = new ListUserRolesUseCase($this->user_repository, $this->role_repository);
		$roles = $use_case->execute((int) $user->get_id());

		$this->assertCount(2, $roles);
		$this->assertEquals('admin', $roles[0]->get_slug());
		$this->assertEquals('student', $roles[1]->get_slug());
	}

	/**
	 * Test that non-existent user throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_list_roles_for_missing_user_throws_not_found(): void
	{
		$use_case = new ListUserRolesUseCase($this->user_repository, $this->role_repository);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('User not found');
		$use_case->execute(9999);
	}
}
