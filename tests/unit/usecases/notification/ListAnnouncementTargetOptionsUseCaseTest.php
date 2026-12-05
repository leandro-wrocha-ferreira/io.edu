<?php

namespace tests\unit\usecases\notification;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\Password;
use app\usecases\notification\ListAnnouncementTargetOptionsUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockRoleRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for ListAnnouncementTargetOptionsUseCase.
 */
class ListAnnouncementTargetOptionsUseCaseTest extends TestCase
{
	private MockCourseRepository $course_repository;
	private MockClassRepository $class_repository;
	private MockRoleRepository $role_repository;
	private MockUserRepository $user_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private ListAnnouncementTargetOptionsUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->course_repository = new MockCourseRepository();
		$this->class_repository = new MockClassRepository();
		$this->role_repository = new MockRoleRepository();
		$this->user_repository = new MockUserRepository();
		$this->enrollment_repository = new MockEnrollmentRepository($this->user_repository);

		$this->use_case = new ListAnnouncementTargetOptionsUseCase(
			$this->course_repository,
			$this->class_repository,
			$this->role_repository,
			$this->user_repository,
			$this->enrollment_repository
		);
	}

	/**
	 * Test form options return courses, classes, non-student roles, and eligible students.
	 *
	 * @return void
	 */
	public function test_returns_courses_classes_admin_roles_and_filtered_students(): void
	{
		$admin_role = $this->role_repository->save(Role::create('Administrador', RoleSlug::ADMIN));
		$manager_role = $this->role_repository->save(Role::create('Gestor', 'manager'));
		$student_role = $this->role_repository->save(Role::create('Aluno', RoleSlug::STUDENT));

		$course = $this->course_repository->save(Course::create(1, 'Curso de PHP', CourseStatus::ACTIVE));
		$course_class = $this->class_repository->save(CourseClass::create(
			(int) $course->get_id(),
			'Turma 2026',
			null,
			ClassStatus::OPEN_ENROLLMENT
		));

		$student_one = $this->user_repository->save(User::create(
			'Carlos Eduardo',
			new Email('carlos@ioedu.com.br'),
			Password::from_hash(password_hash('Secret@123', PASSWORD_BCRYPT)),
			null,
			true,
			null,
			null,
			null,
			RoleSlug::STUDENT,
			[RoleSlug::STUDENT]
		));
		$this->user_repository->sync_user_roles((int) $student_one->get_id(), [(int) $student_role->get_id()]);

		$student_two = $this->user_repository->save(User::create(
			'Fernanda Lima',
			new Email('fernanda@ioedu.com.br'),
			Password::from_hash(password_hash('Secret@123', PASSWORD_BCRYPT)),
			null,
			true,
			null,
			null,
			null,
			RoleSlug::STUDENT,
			[RoleSlug::STUDENT]
		));
		$this->user_repository->sync_user_roles((int) $student_two->get_id(), [(int) $student_role->get_id()]);

		$enrollment = Enrollment::create(
			(int) $student_one->get_id(),
			(int) $course->get_id(),
			EnrollmentOrigin::free(),
			EnrollmentStatus::pending_payment(),
			(int) $course_class->get_id()
		);
		$enrollment->activate();
		$this->enrollment_repository->save($enrollment);

		$options = $this->use_case->execute();
		$this->assertCount(1, $options['courses']);
		$this->assertCount(1, $options['classes']);
		$this->assertCount(2, $options['admin_roles']);
		$this->assertSame((int) $admin_role->get_id(), $options['admin_roles'][0]->get_id());
		$this->assertSame((int) $manager_role->get_id(), $options['admin_roles'][1]->get_id());
		$this->assertCount(2, $options['students']);

		$class_students = $this->use_case->execute('students', (int) $course->get_id(), (int) $course_class->get_id(), 'Carlos');
		$this->assertCount(1, $class_students['students']);
		$this->assertSame('Carlos Eduardo', $class_students['students'][0]->get_name());
	}
}
