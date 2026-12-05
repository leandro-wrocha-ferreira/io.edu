<?php

namespace tests\unit\usecases\certificate;

use app\domain\certificate\Certificate;
use app\domain\course\constants\ContentStatus;
use app\domain\course\Course;
use app\domain\course\CourseLesson;
use app\domain\course\CourseModule;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\EnrollmentLessonProgress;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\Password;
use app\domain\sales\Charge;
use app\domain\sales\Order;
use app\domain\sales\Subscription;
use app\domain\sales\value_objects\ChargeStatus;
use app\domain\sales\value_objects\OrderStatus;
use app\domain\sales\value_objects\SubscriptionStatus;
use app\usecases\certificate\IssueCourseCertificateUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCertificateRepository;
use tests\unit\mocks\repositories\MockChargeRepository;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentLessonProgressRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockOrderRepository;
use tests\unit\mocks\repositories\MockSubscriptionRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for IssueCourseCertificateUseCase.
 */
class IssueCourseCertificateUseCaseTest extends TestCase
{
	private MockCertificateRepository $certificate_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockCourseModuleRepository $module_repository;
	private MockCourseLessonRepository $lesson_repository;
	private MockEnrollmentLessonProgressRepository $progress_repository;
	private MockUserRepository $user_repository;
	private MockOrderRepository $order_repository;
	private MockChargeRepository $charge_repository;
	private MockSubscriptionRepository $subscription_repository;
	private IssueCourseCertificateUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->certificate_repository = new MockCertificateRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->module_repository = new MockCourseModuleRepository();
		$this->lesson_repository = new MockCourseLessonRepository();
		$this->progress_repository = new MockEnrollmentLessonProgressRepository();
		$this->user_repository = new MockUserRepository();
		$this->order_repository = new MockOrderRepository();
		$this->charge_repository = new MockChargeRepository();
		$this->subscription_repository = new MockSubscriptionRepository();

		$this->use_case = new IssueCourseCertificateUseCase(
			$this->certificate_repository,
			$this->enrollment_repository,
			$this->course_repository,
			$this->module_repository,
			$this->lesson_repository,
			$this->progress_repository,
			$this->user_repository,
			$this->order_repository,
			$this->charge_repository,
			$this->subscription_repository
		);
	}

	/**
	 * Test issuing a certificate for a completed free course persists immutable snapshots.
	 *
	 * @return void
	 */
	public function test_issues_certificate_for_completed_free_course(): void
	{
		$user = $this->create_student('Ana Carolina');
		$course = $this->create_course(true, 40);
		$enrollment = $this->create_active_enrollment((int) $user->get_id(), (int) $course->get_id(), EnrollmentOrigin::free());
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 2, 2);

		$certificate = $this->use_case->execute((int) $user->get_id(), (int) $course->get_id(), 'Instituto io.edu');

		$this->assertNotNull($certificate->get_id());
		$this->assertSame((int) $user->get_id(), $certificate->get_user_id());
		$this->assertSame((int) $course->get_id(), $certificate->get_course_id());
		$this->assertSame((int) $enrollment->get_id(), $certificate->get_enrollment_id());
		$this->assertSame('Ana Carolina', $certificate->get_student_name_snapshot());
		$this->assertSame('Curso Completo', $certificate->get_course_title_snapshot());
		$this->assertSame(40, $certificate->get_workload_hours_snapshot());
		$this->assertSame('Instituto io.edu', $certificate->get_institution_name_snapshot());
		$this->assertMatchesRegularExpression('/^CERT-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', (string) $certificate->get_validation_code());
	}

	/**
	 * Test issuing a certificate for a paid course with paid order and paid charge succeeds.
	 *
	 * @return void
	 */
	public function test_issues_certificate_for_paid_course_with_paid_order_and_charge(): void
	{
		$user = $this->create_student('Carlos Eduardo');
		$course = $this->create_course(true, 20);
		$order = $this->order_repository->save(Order::create(
			'ORD-PAID-01',
			'idem-paid-01',
			(int) $user->get_id(),
			(int) $course->get_id(),
			1,
			'one_time',
			'pix',
			19900,
			'BRL',
			OrderStatus::paid()
		));
		$this->charge_repository->save(Charge::create(
			1,
			'chg-paid-01',
			'pix',
			ChargeStatus::paid(),
			19900,
			'BRL',
			$order->get_id(),
			null,
			null,
			null,
			null,
			null,
			null,
			19900,
			null,
			1
		));

		$enrollment = $this->create_active_enrollment(
			(int) $user->get_id(),
			(int) $course->get_id(),
			EnrollmentOrigin::one_time(),
			$order->get_id()
		);
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 1, 1);

		$certificate = $this->use_case->execute((int) $user->get_id(), (int) $course->get_id());

		$this->assertSame('Carlos Eduardo', $certificate->get_student_name_snapshot());
		$this->assertSame(20, $certificate->get_workload_hours_snapshot());
	}

	/**
	 * Test idempotency returns existing certificate without revalidating subsequent changes.
	 *
	 * @return void
	 */
	public function test_is_idempotent_and_returns_existing_certificate_even_if_enrollment_later_suspended(): void
	{
		$user = $this->create_student('Beatriz Souza');
		$course = $this->create_course(true, 30);
		$enrollment = $this->create_active_enrollment((int) $user->get_id(), (int) $course->get_id(), EnrollmentOrigin::manual());
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 1, 1);

		$first = $this->use_case->execute((int) $user->get_id(), (int) $course->get_id());

		$enrollment->suspend();
		$this->enrollment_repository->save($enrollment);

		$second = $this->use_case->execute((int) $user->get_id(), (int) $course->get_id());

		$this->assertSame($first->get_id(), $second->get_id());
		$this->assertSame((string) $first->get_validation_code(), (string) $second->get_validation_code());
	}

	/**
	 * Test missing course throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_throws_not_found_when_course_does_not_exist(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Course not found');

		$this->use_case->execute(1, 99999);
	}

	/**
	 * Test course with certificate_enabled false throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_when_certificate_is_disabled(): void
	{
		$user = $this->create_student('Aluno Sem Cert');
		$course = $this->create_course(false, 10);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Certificates are not enabled for this course');

		$this->use_case->execute((int) $user->get_id(), (int) $course->get_id());
	}

	/**
	 * Test course completion below 100% throws ConflictException.
	 *
	 * @return void
	 */
	public function test_throws_conflict_when_course_completion_below_100_percent(): void
	{
		$user = $this->create_student('Aluno Parcial');
		$course = $this->create_course(true, 10);
		$enrollment = $this->create_active_enrollment((int) $user->get_id(), (int) $course->get_id(), EnrollmentOrigin::free());
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 2, 1);

		$this->expectException(ConflictException::class);
		$this->expectExceptionMessage('Course must be 100% completed to issue a certificate');

		$this->use_case->execute((int) $user->get_id(), (int) $course->get_id());
	}

	/**
	 * Test course with zero published lessons throws ConflictException.
	 *
	 * @return void
	 */
	public function test_throws_conflict_when_course_has_zero_published_lessons(): void
	{
		$user = $this->create_student('Aluno Curso Vazio');
		$course = $this->create_course(true, 10);
		$this->create_active_enrollment((int) $user->get_id(), (int) $course->get_id(), EnrollmentOrigin::free());

		$this->expectException(ConflictException::class);
		$this->expectExceptionMessage('Course must be 100% completed to issue a certificate');

		$this->use_case->execute((int) $user->get_id(), (int) $course->get_id());
	}

	/**
	 * Test suspended, canceled, or expired enrollment throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_when_enrollment_is_suspended_or_expired(): void
	{
		$user = $this->create_student('Aluno Suspenso');
		$course = $this->create_course(true, 10);
		$enrollment = $this->create_active_enrollment((int) $user->get_id(), (int) $course->get_id(), EnrollmentOrigin::free());
		$enrollment->suspend();
		$this->enrollment_repository->save($enrollment);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('You do not have an active enrollment for this course');

		$this->use_case->execute((int) $user->get_id(), (int) $course->get_id());
	}

	/**
	 * Test pending or refunded order blocks certificate issuance.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_when_order_is_pending_or_refunded(): void
	{
		$user = $this->create_student('Aluno Order Pendente');
		$course = $this->create_course(true, 10);
		$order = $this->order_repository->save(Order::create(
			'ORD-PEND-01',
			'idem-pend-01',
			(int) $user->get_id(),
			(int) $course->get_id(),
			1,
			'one_time',
			'boleto',
			15000,
			'BRL',
			OrderStatus::pending()
		));
		$enrollment = $this->create_active_enrollment(
			(int) $user->get_id(),
			(int) $course->get_id(),
			EnrollmentOrigin::one_time(),
			$order->get_id()
		);
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 1, 1);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Payment pending or irregular: certificate cannot be issued');

		$this->use_case->execute((int) $user->get_id(), (int) $course->get_id());
	}

	/**
	 * Test chargeback or overdue charge blocks certificate issuance.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_when_charge_is_chargeback_or_overdue(): void
	{
		$user = $this->create_student('Aluno Inadimplente');
		$course = $this->create_course(true, 10);
		$order = $this->order_repository->save(Order::create(
			'ORD-SUB-01',
			'idem-sub-01',
			(int) $user->get_id(),
			(int) $course->get_id(),
			1,
			'subscription',
			'credit_card',
			9900,
			'BRL',
			OrderStatus::paid()
		));
		$subscription = $this->subscription_repository->save(Subscription::create(
			(int) $order->get_id(),
			'SUB-01',
			(int) $user->get_id(),
			(int) $course->get_id(),
			1,
			1,
			1,
			1,
			'monthly',
			'credit_card',
			9900,
			'BRL',
			SubscriptionStatus::active()
		));
		$this->charge_repository->save(Charge::create(
			1,
			'chg-cbk-01',
			'credit_card',
			new ChargeStatus(ChargeStatus::CHARGEBACK),
			9900,
			'BRL',
			$order->get_id(),
			$subscription->get_id()
		));

		$enrollment = $this->create_active_enrollment(
			(int) $user->get_id(),
			(int) $course->get_id(),
			EnrollmentOrigin::subscription(),
			$order->get_id(),
			$subscription->get_id()
		);
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 1, 1);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Payment pending or irregular: certificate cannot be issued');

		$this->use_case->execute((int) $user->get_id(), (int) $course->get_id());
	}

	/**
	 * Test past-due pending charge blocks certificate issuance.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_when_pending_charge_due_date_is_past(): void
	{
		$user = $this->create_student('Aluno Boleto Vencido');
		$course = $this->create_course(true, 10);
		$order = $this->order_repository->save(Order::create(
			'ORD-PART-01',
			'idem-part-01',
			(int) $user->get_id(),
			(int) $course->get_id(),
			1,
			'one_time',
			'credit_card',
			20000,
			'BRL',
			OrderStatus::partially_paid(),
			2
		));
		$this->charge_repository->save(Charge::create(
			1,
			'chg-inst-1',
			'credit_card',
			ChargeStatus::paid(),
			10000,
			'BRL',
			$order->get_id(),
			null,
			null,
			null,
			null,
			null,
			null,
			10000,
			null,
			1
		));
		$this->charge_repository->save(Charge::create(
			1,
			'chg-inst-2',
			'credit_card',
			ChargeStatus::pending(),
			10000,
			'BRL',
			$order->get_id(),
			null,
			null,
			null,
			null,
			null,
			null,
			null,
			null,
			2,
			new DateTime('-2 days')
		));

		$enrollment = $this->create_active_enrollment(
			(int) $user->get_id(),
			(int) $course->get_id(),
			EnrollmentOrigin::one_time(),
			$order->get_id()
		);
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 1, 1);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Payment pending or irregular: certificate cannot be issued');

		$this->use_case->execute((int) $user->get_id(), (int) $course->get_id());
	}

	/**
	 * Test refunded order blocks certificate issuance.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_when_order_is_refunded(): void
	{
		$user = $this->create_student('Aluno Reembolsado');
		$course = $this->create_course(true, 10);
		$order = $this->order_repository->save(Order::create(
			'ORD-REF-01',
			'idem-ref-01',
			(int) $user->get_id(),
			(int) $course->get_id(),
			1,
			'one_time',
			'pix',
			15000,
			'BRL',
			OrderStatus::refunded()
		));
		$enrollment = $this->create_active_enrollment(
			(int) $user->get_id(),
			(int) $course->get_id(),
			EnrollmentOrigin::one_time(),
			$order->get_id()
		);
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 1, 1);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Payment pending or irregular: certificate cannot be issued');

		$this->use_case->execute((int) $user->get_id(), (int) $course->get_id());
	}

	/**
	 * Test subscription with a failed charge that was subsequently paid in the same cycle issues certificate.
	 *
	 * @return void
	 */
	public function test_issues_certificate_when_failed_cycle_charge_was_later_paid(): void
	{
		$user = $this->create_student('Aluno Assinatura Recuperada');
		$course = $this->create_course(true, 15);
		$order = $this->order_repository->save(Order::create(
			'ORD-REC-01',
			'idem-rec-01',
			(int) $user->get_id(),
			(int) $course->get_id(),
			1,
			'subscription',
			'credit_card',
			9900,
			'BRL',
			OrderStatus::paid()
		));
		$subscription = $this->subscription_repository->save(Subscription::create(
			(int) $order->get_id(),
			'SUB-REC-01',
			(int) $user->get_id(),
			(int) $course->get_id(),
			1,
			1,
			1,
			1,
			'monthly',
			'credit_card',
			9900,
			'BRL',
			SubscriptionStatus::active()
		));
		$this->charge_repository->save(Charge::create(
			1,
			'chg-fail-cycle1',
			'credit_card',
			new ChargeStatus(ChargeStatus::FAILED),
			9900,
			'BRL',
			$order->get_id(),
			$subscription->get_id(),
			77
		));
		$this->charge_repository->save(Charge::create(
			1,
			'chg-paid-cycle1',
			'credit_card',
			ChargeStatus::paid(),
			9900,
			'BRL',
			$order->get_id(),
			$subscription->get_id(),
			77,
			null,
			null,
			null,
			null,
			9900
		));

		$enrollment = $this->create_active_enrollment(
			(int) $user->get_id(),
			(int) $course->get_id(),
			EnrollmentOrigin::subscription(),
			$order->get_id(),
			$subscription->get_id()
		);
		$this->create_published_curriculum_and_complete((int) $course->get_id(), (int) $enrollment->get_id(), 1, 1);

		$certificate = $this->use_case->execute((int) $user->get_id(), (int) $course->get_id());

		$this->assertNotNull($certificate->get_id());
		$this->assertSame('Aluno Assinatura Recuperada', $certificate->get_student_name_snapshot());
	}

	/**
	 * Helper to create a student user in mock repository.
	 *
	 * @param string $name Student name
	 * @return User
	 */
	private function create_student(string $name): User
	{
		return $this->user_repository->save(User::create(
			$name,
			new Email(strtolower(str_replace(' ', '.', $name)) . uniqid() . '@ioedu.com.br'),
			new Password('Secret@123')
		));
	}

	/**
	 * Helper to create an active course.
	 *
	 * @param bool $certificate_enabled Certificate flag
	 * @param int|null $workload_hours Workload in hours
	 * @return Course
	 */
	private function create_course(bool $certificate_enabled, ?int $workload_hours): Course
	{
		return $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Completo',
			status: CourseStatus::ACTIVE,
			workload: $workload_hours !== null ? new Workload($workload_hours) : null,
			certificate_enabled: $certificate_enabled
		));
	}

	/**
	 * Helper to create and activate an enrollment.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param EnrollmentOrigin $origin Origin
	 * @param int|null $order_id Order ID
	 * @param int|null $subscription_id Subscription ID
	 * @return Enrollment
	 */
	private function create_active_enrollment(
		int $user_id,
		int $course_id,
		EnrollmentOrigin $origin,
		?int $order_id = null,
		?int $subscription_id = null
	): Enrollment
	{
		$enrollment = Enrollment::create(
			$user_id,
			$course_id,
			$origin,
			EnrollmentStatus::pending_payment(),
			null,
			$order_id,
			$subscription_id
		);
		$enrollment->activate();

		return $this->enrollment_repository->save($enrollment);
	}

	/**
	 * Helper to create published lessons and mark a subset completed.
	 *
	 * @param int $course_id Course ID
	 * @param int $enrollment_id Enrollment ID
	 * @param int $total_lessons Number of published lessons
	 * @param int $completed_lessons Number of lessons to complete
	 * @return void
	 */
	private function create_published_curriculum_and_complete(
		int $course_id,
		int $enrollment_id,
		int $total_lessons,
		int $completed_lessons
	): void
	{
		$module = $this->module_repository->save(CourseModule::create(
			$course_id,
			'Módulo Principal',
			null,
			1,
			ContentStatus::PUBLISHED
		));

		for ($index = 1; $index <= $total_lessons; $index++) {
			$lesson = $this->lesson_repository->save(CourseLesson::create(
				(int) $module->get_id(),
				'Aula ' . $index,
				null,
				$index,
				ContentStatus::PUBLISHED
			));

			if ($index <= $completed_lessons) {
				$progress = EnrollmentLessonProgress::create($enrollment_id, (int) $lesson->get_id());
				$progress->mark_completed();
				$this->progress_repository->save($progress);
			}
		}
	}
}
