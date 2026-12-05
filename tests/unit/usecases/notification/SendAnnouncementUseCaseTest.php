<?php

namespace tests\unit\usecases\notification;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\Password;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\usecases\notification\SendAnnouncementUseCase;
use app\usecases\notification\jobs\DispatchAnnouncementNotificationsJob;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockQueue;
use tests\unit\mocks\repositories\MockAnnouncementRepository;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockRoleRepository;
use tests\unit\mocks\repositories\MockTransactionManager;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for SendAnnouncementUseCase.
 */
class SendAnnouncementUseCaseTest extends TestCase
{
	private MockUserRepository $user_repository;
	private MockRoleRepository $role_repository;
	private MockCourseRepository $course_repository;
	private MockClassRepository $class_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockAnnouncementRepository $announcement_repository;
	private MockTransactionManager $transaction;
	private MockQueue $queue;
	private SendAnnouncementUseCase $use_case;

	private Role $admin_role;
	private Role $student_role;
	private Role $manager_role;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->user_repository = new MockUserRepository();
		$this->role_repository = new MockRoleRepository();
		$this->course_repository = new MockCourseRepository();
		$this->class_repository = new MockClassRepository();
		$this->enrollment_repository = new MockEnrollmentRepository($this->user_repository);
		$this->announcement_repository = new MockAnnouncementRepository($this->user_repository);
		$this->transaction = new MockTransactionManager();
		$this->queue = new MockQueue();

		$this->admin_role = $this->role_repository->save(Role::create('Admin', RoleSlug::ADMIN));
		$this->student_role = $this->role_repository->save(Role::create('Aluno', RoleSlug::STUDENT));
		$this->manager_role = $this->role_repository->save(Role::create('Gestor', 'manager'));

		$this->use_case = new SendAnnouncementUseCase(
			$this->announcement_repository,
			$this->user_repository,
			$this->role_repository,
			$this->enrollment_repository,
			$this->course_repository,
			$this->class_repository,
			$this->transaction,
			$this->queue
		);
	}

	/**
	 * Test sending announcement to all active students excludes inactive and deleted users.
	 *
	 * @return void
	 */
	public function test_send_to_all_active_students_creates_unread_recipients_and_dispatches_job(): void
	{
		$sender = $this->create_user('Admin Sender', 'sender@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);
		$student_one = $this->create_user('Aluno Um', 'aluno1@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);
		$student_two = $this->create_user('Aluno Dois', 'aluno2@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);
		$inactive_student = $this->create_user('Aluno Inativo', 'inativo@ioedu.com.br', [(int) $this->student_role->get_id()], false, RoleSlug::STUDENT);

		$announcement = $this->use_case->execute(
			(int) $sender->get_id(),
			'Aviso Geral',
			'Conteúdo para todos os alunos.',
			AnnouncementPriority::IMPORTANT,
			TargetType::ALL_STUDENTS
		);

		$this->assertNotNull($announcement->get_id());
		$this->assertTrue($this->transaction->was_committed());
		$this->assertSame(1, $this->announcement_repository->count_unread_by_user((int) $student_one->get_id()));
		$this->assertSame(1, $this->announcement_repository->count_unread_by_user((int) $student_two->get_id()));
		$this->assertSame(0, $this->announcement_repository->count_unread_by_user((int) $inactive_student->get_id()));

		$recipients = $this->announcement_repository->find_recipients_status_by_announcement((int) $announcement->get_id());
		$this->assertCount(2, $recipients);
		foreach ($recipients as $recipient) {
			$this->assertNull($recipient->get_read_at());
		}

		$this->queue->assert_dispatched(DispatchAnnouncementNotificationsJob::class, 'low');
	}

	/**
	 * Test sending announcement to a single active student delivers only to that student.
	 *
	 * @return void
	 */
	public function test_send_to_single_student_delivers_only_to_target_student(): void
	{
		$sender = $this->create_user('Admin', 'admin@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);
		$target_student = $this->create_user('Alvo Único', 'unico@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);
		$other_student = $this->create_user('Outro Aluno', 'outro@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);

		$announcement = $this->use_case->execute(
			(int) $sender->get_id(),
			'Aviso Individual',
			'Mensagem privada para o aluno.',
			AnnouncementPriority::NORMAL,
			TargetType::SINGLE_STUDENT,
			null,
			null,
			null,
			(int) $target_student->get_id()
		);

		$recipients = $this->announcement_repository->find_recipients_status_by_announcement((int) $announcement->get_id());
		$this->assertCount(1, $recipients);
		$this->assertSame((int) $target_student->get_id(), $recipients[0]->get_recipient_user_id());
		$this->assertSame(0, $this->announcement_repository->count_unread_by_user((int) $other_student->get_id()));
	}

	/**
	 * Test sending announcement to selected class students deduplicates repeated IDs.
	 *
	 * @return void
	 */
	public function test_send_to_selected_class_students_deduplicates_recipients(): void
	{
		$sender = $this->create_user('Admin', 'admin@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);
		$course = $this->create_course('Curso DDD');
		$course_class = $this->create_class((int) $course->get_id(), 'Turma A');

		$student_one = $this->create_user('Maria', 'maria@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);
		$student_two = $this->create_user('Pedro', 'pedro@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);
		$student_three = $this->create_user('Joana', 'joana@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);

		$this->create_active_enrollment((int) $student_one->get_id(), (int) $course->get_id(), (int) $course_class->get_id());
		$this->create_active_enrollment((int) $student_two->get_id(), (int) $course->get_id(), (int) $course_class->get_id());
		$this->create_active_enrollment((int) $student_three->get_id(), (int) $course->get_id(), (int) $course_class->get_id());

		$announcement = $this->use_case->execute(
			(int) $sender->get_id(),
			'Mentoria Extra',
			'Link da sessão especial.',
			AnnouncementPriority::URGENT,
			TargetType::SELECTED_CLASS_STUDENTS,
			(int) $course->get_id(),
			(int) $course_class->get_id(),
			null,
			null,
			[(int) $student_one->get_id(), (int) $student_one->get_id(), (int) $student_two->get_id()]
		);

		$recipients = $this->announcement_repository->find_recipients_status_by_announcement((int) $announcement->get_id());
		$this->assertCount(2, $recipients);
		$this->assertSame(1, $this->announcement_repository->count_unread_by_user((int) $student_one->get_id()));
		$this->assertSame(1, $this->announcement_repository->count_unread_by_user((int) $student_two->get_id()));
		$this->assertSame(0, $this->announcement_repository->count_unread_by_user((int) $student_three->get_id()));
	}

	/**
	 * Test sending announcement to all active students in a course/class excludes suspended enrollments.
	 *
	 * @return void
	 */
	public function test_send_to_all_class_students_includes_only_active_enrollments(): void
	{
		$sender = $this->create_user('Admin', 'admin@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);
		$course = $this->create_course('Curso Arquitetura');
		$class_a = $this->create_class((int) $course->get_id(), 'Turma A');
		$class_b = $this->create_class((int) $course->get_id(), 'Turma B');

		$active_in_a = $this->create_user('Ativo A', 'ativoa@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);
		$suspended_in_a = $this->create_user('Suspenso A', 'suspensoa@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);
		$active_in_b = $this->create_user('Ativo B', 'ativob@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);

		$this->create_active_enrollment((int) $active_in_a->get_id(), (int) $course->get_id(), (int) $class_a->get_id());
		$suspended_enrollment = $this->create_active_enrollment((int) $suspended_in_a->get_id(), (int) $course->get_id(), (int) $class_a->get_id());
		$suspended_enrollment->suspend();
		$this->enrollment_repository->save($suspended_enrollment);
		$this->create_active_enrollment((int) $active_in_b->get_id(), (int) $course->get_id(), (int) $class_b->get_id());

		$announcement = $this->use_case->execute(
			(int) $sender->get_id(),
			'Aviso Turma A',
			'Material atualizado.',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_CLASS_STUDENTS,
			null,
			(int) $class_a->get_id()
		);

		$this->assertSame((int) $course->get_id(), $announcement->get_target_course_id());
		$recipients = $this->announcement_repository->find_recipients_status_by_announcement((int) $announcement->get_id());
		$this->assertCount(1, $recipients);
		$this->assertSame((int) $active_in_a->get_id(), $recipients[0]->get_recipient_user_id());
	}

	/**
	 * Test sending announcement to an administrative role creates individual records for each role member.
	 *
	 * @return void
	 */
	public function test_send_to_admin_role_delivers_to_all_active_members_of_role(): void
	{
		$sender = $this->create_user('Admin', 'admin@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);
		$manager_one = $this->create_user('Gestor Um', 'gestor1@ioedu.com.br', [(int) $this->manager_role->get_id()], true, 'manager');
		$manager_two = $this->create_user('Gestor Dois', 'gestor2@ioedu.com.br', [(int) $this->manager_role->get_id()], true, 'manager');
		$inactive_manager = $this->create_user('Gestor Inativo', 'gestor3@ioedu.com.br', [(int) $this->manager_role->get_id()], false, 'manager');
		$student = $this->create_user('Aluno', 'aluno@ioedu.com.br', [(int) $this->student_role->get_id()], true, RoleSlug::STUDENT);

		$announcement = $this->use_case->execute(
			(int) $sender->get_id(),
			'Alinhamento Interno',
			'Reunião pedagógica sexta-feira.',
			AnnouncementPriority::IMPORTANT,
			TargetType::ADMIN_ROLE,
			null,
			null,
			(int) $this->manager_role->get_id()
		);

		$recipients = $this->announcement_repository->find_recipients_status_by_announcement((int) $announcement->get_id());
		$this->assertCount(2, $recipients);
		$this->assertSame(1, $this->announcement_repository->count_unread_by_user((int) $manager_one->get_id()));
		$this->assertSame(1, $this->announcement_repository->count_unread_by_user((int) $manager_two->get_id()));
		$this->assertSame(0, $this->announcement_repository->count_unread_by_user((int) $inactive_manager->get_id()));
		$this->assertSame(0, $this->announcement_repository->count_unread_by_user((int) $student->get_id()));
	}

	/**
	 * Test selecting student role for admin_role target throws ValidationException.
	 *
	 * @return void
	 */
	public function test_admin_role_target_rejects_student_role(): void
	{
		$sender = $this->create_user('Admin', 'admin@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Selected role is not an administrative role');

		$this->use_case->execute(
			(int) $sender->get_id(),
			'Erro de Papel',
			'Conteúdo',
			AnnouncementPriority::NORMAL,
			TargetType::ADMIN_ROLE,
			null,
			null,
			(int) $this->student_role->get_id()
		);
	}

	/**
	 * Test empty eligible recipients throws ValidationException without creating orphan announcement.
	 *
	 * @return void
	 */
	public function test_no_eligible_recipients_throws_validation_and_does_not_persist_announcement(): void
	{
		$sender = $this->create_user('Admin', 'admin@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);
		$course = $this->create_course('Curso Vazio');

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('No eligible recipients found for the selected target');

		try {
			$this->use_case->execute(
				(int) $sender->get_id(),
				'Aviso Sem Alunos',
				'Ninguém matriculado',
				AnnouncementPriority::NORMAL,
				TargetType::ALL_CLASS_STUDENTS,
				(int) $course->get_id()
			);
		} finally {
			$this->assertSame(0, $this->announcement_repository->count_all());
			$this->assertCount(0, $this->queue->get_dispatched());
		}
	}

	/**
	 * Test non-existent single student throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_single_student_not_found_throws_not_found_exception(): void
	{
		$sender = $this->create_user('Admin', 'admin@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('User not found');

		$this->use_case->execute(
			(int) $sender->get_id(),
			'Aviso',
			'Conteúdo',
			AnnouncementPriority::NORMAL,
			TargetType::SINGLE_STUDENT,
			null,
			null,
			null,
			99999
		);
	}

	/**
	 * Test non-existent course throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_non_existent_course_throws_not_found_exception(): void
	{
		$sender = $this->create_user('Admin', 'admin@ioedu.com.br', [(int) $this->admin_role->get_id()], true, RoleSlug::ADMIN);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Course not found');

		$this->use_case->execute(
			(int) $sender->get_id(),
			'Aviso',
			'Conteúdo',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_CLASS_STUDENTS,
			99999
		);
	}

	/**
	 * Helper to create a user and assign roles in mock repositories.
	 *
	 * @param string $name User name
	 * @param string $email Email address
	 * @param array<int> $role_ids Role IDs
	 * @param bool $is_active Active flag
	 * @param string $primary_role Primary role slug
	 * @return User
	 */
	private function create_user(
		string $name,
		string $email,
		array $role_ids,
		bool $is_active = true,
		string $primary_role = RoleSlug::STUDENT
	): User
	{
		$user = $this->user_repository->save(User::create(
			$name,
			new Email($email),
			Password::from_hash(password_hash('Secret@123', PASSWORD_BCRYPT)),
			null,
			$is_active,
			null,
			null,
			null,
			$primary_role,
			[$primary_role]
		));

		$this->user_repository->sync_user_roles((int) $user->get_id(), $role_ids);

		return $user;
	}

	/**
	 * Helper to create an active course.
	 *
	 * @param string $title Course title
	 * @return Course
	 */
	private function create_course(string $title): Course
	{
		return $this->course_repository->save(Course::create(
			1,
			$title,
			CourseStatus::ACTIVE
		));
	}

	/**
	 * Helper to create an open course class.
	 *
	 * @param int $course_id Course ID
	 * @param string $name Class name
	 * @return CourseClass
	 */
	private function create_class(int $course_id, string $name): CourseClass
	{
		return $this->class_repository->save(CourseClass::create(
			$course_id,
			$name,
			null,
			ClassStatus::OPEN_ENROLLMENT
		));
	}

	/**
	 * Helper to create an active enrollment.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param int|null $class_id Class ID
	 * @return Enrollment
	 */
	private function create_active_enrollment(int $user_id, int $course_id, ?int $class_id = null): Enrollment
	{
		$enrollment = Enrollment::create(
			$user_id,
			$course_id,
			EnrollmentOrigin::free(),
			EnrollmentStatus::pending_payment(),
			$class_id
		);
		$enrollment->activate();

		return $this->enrollment_repository->save($enrollment);
	}
}
