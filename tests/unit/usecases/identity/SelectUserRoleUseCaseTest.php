<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\SelectUserRoleUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Test suite for SelectUserRoleUseCase.
 */
class SelectUserRoleUseCaseTest extends TestCase
{
	/** @var MockUserRepository */
	private MockUserRepository $user_repository;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		$this->user_repository = new MockUserRepository();
	}

	/**
	 * Test selecting an assigned role updates the active role on User.
	 *
	 * @return void
	 */
	public function test_select_assigned_role_succeeds(): void
	{
		$user = $this->user_repository->save(
			User::create('Maria', new Email('maria@example.com'), 'secret123', null, true, null, null, null, null, ['admin', 'student'])
		);

		$use_case = new SelectUserRoleUseCase($this->user_repository);
		$selected_user = $use_case->execute((int) $user->get_id(), 'student');

		$this->assertEquals('student', $selected_user->get_role());
	}

	/**
	 * Test selecting an unassigned role throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_select_unassigned_role_throws_forbidden(): void
	{
		$user = $this->user_repository->save(
			User::create('Aluno', new Email('aluno@example.com'), 'secret123', null, true, null, null, null, null, ['student'])
		);

		$use_case = new SelectUserRoleUseCase($this->user_repository);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Access forbidden');
		$use_case->execute((int) $user->get_id(), 'admin');
	}

	/**
	 * Test selecting role for inactive user throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_select_role_for_inactive_user_throws_forbidden(): void
	{
		$user = $this->user_repository->save(
			User::create('Inativo', new Email('inativo@example.com'), 'secret123', null, false, null, null, null, null, ['admin', 'student'])
		);

		$use_case = new SelectUserRoleUseCase($this->user_repository);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Access forbidden');
		$use_case->execute((int) $user->get_id(), 'admin');
	}

	/**
	 * Test selecting role for missing user throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_select_role_for_missing_user_throws_not_found(): void
	{
		$use_case = new SelectUserRoleUseCase($this->user_repository);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('User not found');
		$use_case->execute(9999, 'admin');
	}
}
