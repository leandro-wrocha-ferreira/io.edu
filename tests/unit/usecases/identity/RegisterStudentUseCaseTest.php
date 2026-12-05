<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\RegisterStudentUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockEmailTemplateRenderer;
use tests\unit\mocks\ports\MockMailer;
use tests\unit\mocks\repositories\MockEmailVerificationRepository;
use tests\unit\mocks\repositories\MockRoleRepository;
use tests\unit\mocks\repositories\MockTransactionManager;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for RegisterStudentUseCase.
 */
class RegisterStudentUseCaseTest extends TestCase
{
	private MockUserRepository $user_repository;
	private MockRoleRepository $role_repository;
	private MockEmailVerificationRepository $verification_repository;
	private MockTransactionManager $transaction;
	private MockMailer $mailer;
	private MockEmailTemplateRenderer $template_renderer;
	private RegisterStudentUseCase $use_case;

	/**
	 * Set up test dependencies before each test.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->user_repository = new MockUserRepository();
		$this->role_repository = new MockRoleRepository();
		$this->verification_repository = new MockEmailVerificationRepository();
		$this->transaction = new MockTransactionManager();
		$this->mailer = new MockMailer();
		$this->template_renderer = new MockEmailTemplateRenderer();

		$this->use_case = new RegisterStudentUseCase(
			$this->user_repository,
			$this->role_repository,
			$this->verification_repository,
			$this->transaction,
			$this->mailer,
			$this->template_renderer
		);
	}

	/**
	 * Test successful student registration creates unverified user, token, and sends email.
	 *
	 * @return void
	 */
	public function test_register_student_successfully(): void
	{
		$this->role_repository->save(Role::create('Aluno', RoleSlug::STUDENT, 'Perfil de aluno'));

		$user = $this->use_case->execute(
			'Maria Silva',
			'  MARIA@EXAMPLE.COM ',
			'Secret123!',
			'http://localhost:8080/confirmar-email',
			'IO.EDU'
		);

		$this->assertNotNull($user->get_id());
		$this->assertEquals('Maria Silva', $user->get_name());
		$this->assertEquals('maria@example.com', (string) $user->get_email());
		$this->assertTrue($user->is_active());
		$this->assertFalse($user->is_email_verified());
		$this->assertNull($user->get_email_verified_at());
		$this->assertEquals([RoleSlug::STUDENT], $user->get_roles());

		$pending_token = $this->verification_repository->find_latest_pending_by_user_id((int) $user->get_id());
		$this->assertNotNull($pending_token);
		$this->assertEquals(64, strlen($pending_token->get_token_hash()));
		$this->assertFalse($pending_token->is_used());
		$this->assertFalse($pending_token->is_expired());

		$this->assertCount(1, $this->template_renderer->rendered_calls);
		$this->assertEquals('confirm_email', $this->template_renderer->rendered_calls[0]['template']);
		$this->assertCount(1, $this->mailer->sent_messages);
		$sent_message = $this->mailer->sent_messages[0];
		$this->assertEquals('maria@example.com', (string) $sent_message->get_to_email());
		$this->assertStringContainsString('http://localhost:8080/confirmar-email/', $sent_message->get_html_body());
	}

	/**
	 * Test that registering with an existing email throws ValidationException.
	 *
	 * @return void
	 */
	public function test_register_duplicate_email_throws_validation_exception(): void
	{
		$this->role_repository->save(Role::create('Aluno', RoleSlug::STUDENT, 'Perfil de aluno'));
		$this->user_repository->save(User::create('Existing', new Email('existing@example.com'), 'Secret123!'));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Email is already in use');

		$this->use_case->execute(
			'Other User',
			'existing@example.com',
			'Secret123!',
			'http://localhost:8080/confirmar-email'
		);
	}

	/**
	 * Test that missing student role throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_register_without_student_role_throws_not_found_exception(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Role not found');

		$this->use_case->execute(
			'Maria Silva',
			'maria@example.com',
			'Secret123!',
			'http://localhost:8080/confirmar-email'
		);
	}
}
