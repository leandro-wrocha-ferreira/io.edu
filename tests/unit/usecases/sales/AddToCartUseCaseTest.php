<?php

namespace tests\unit\usecases\sales;

use app\domain\commercial\Product;
use app\domain\commercial\value_objects\BillingModel;
use app\domain\commercial\value_objects\EnabledPaymentMethods;
use app\domain\commercial\value_objects\InstallmentLimit;
use app\domain\commercial\value_objects\Price;
use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\sales\AddToCartUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCartRepository;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockProductRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for AddToCartUseCase.
 */
class AddToCartUseCaseTest extends TestCase
{
	private MockCartRepository $cart_repository;
	private MockCourseRepository $course_repository;
	private MockProductRepository $product_repository;
	private MockClassRepository $class_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockUserRepository $user_repository;
	private AddToCartUseCase $use_case;

	/**
	 * Set up test dependencies.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->cart_repository = new MockCartRepository();
		$this->course_repository = new MockCourseRepository();
		$this->product_repository = new MockProductRepository();
		$this->class_repository = new MockClassRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->user_repository = new MockUserRepository();

		$this->use_case = new AddToCartUseCase(
			$this->cart_repository,
			$this->course_repository,
			$this->product_repository,
			$this->class_repository,
			$this->enrollment_repository,
			$this->user_repository
		);
	}

	/**
	 * Test adding a valid eligible course creates active cart with 1 item and avoids duplicates on re-add.
	 *
	 * @return void
	 */
	public function test_add_course_and_update_class_without_duplicating(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('cart@example.com'), 'Secret@123'));
		$course = $this->create_course('Curso DDD');
		$this->product_repository->save(Product::create(
			$course->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(3),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			1,
			1
		));
		$class_one = $this->class_repository->save(CourseClass::create($course->get_id(), 'Turma 1', null, ClassStatus::open_enrollment()));
		$class_two = $this->class_repository->save(CourseClass::create($course->get_id(), 'Turma 2', null, ClassStatus::open_enrollment()));

		$cart = $this->use_case->execute($user->get_id(), $course->get_id(), $class_one->get_id());
		$this->assertSame(1, $cart->count_items());
		$this->assertSame($class_one->get_id(), $cart->find_item($course->get_id())->get_class_id());

		$updated_cart = $this->use_case->execute($user->get_id(), $course->get_id(), $class_two->get_id());
		$this->assertSame(1, $updated_cart->count_items());
		$this->assertSame($class_two->get_id(), $updated_cart->find_item($course->get_id())->get_class_id());
	}

	/**
	 * Test adding a course with a single open class auto-selects it when class_id is omitted.
	 *
	 * @return void
	 */
	public function test_single_open_class_is_auto_selected(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('single@example.com'), 'Secret@123'));
		$course = $this->create_course('Curso Turma Unica');
		$this->product_repository->save(Product::create($course->get_id(), true));
		$single_class = $this->class_repository->save(CourseClass::create($course->get_id(), 'Turma Unica', null, ClassStatus::open_enrollment()));

		$cart = $this->use_case->execute($user->get_id(), $course->get_id());

		$this->assertSame($single_class->get_id(), $cart->find_item($course->get_id())->get_class_id());
	}

	/**
	 * Test unknown user throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_unknown_user_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('User not found');

		$this->use_case->execute(9999, 1);
	}

	/**
	 * Test unavailable course throws ValidationException.
	 *
	 * @return void
	 */
	public function test_unavailable_course_throws_validation(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('u2@example.com'), 'Secret@123'));
		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Fechado',
			status: CourseStatus::ACTIVE,
			is_available_for_sale: false
		));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Course is not available for sale');

		$this->use_case->execute($user->get_id(), $course->get_id());
	}

	/**
	 * Test already enrolled student cannot add course to cart.
	 *
	 * @return void
	 */
	public function test_already_enrolled_throws_conflict(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('enrolled@example.com'), 'Secret@123'));
		$course = $this->create_course('Curso Matriculado');
		$this->product_repository->save(Product::create($course->get_id(), true));
		$this->enrollment_repository->save(Enrollment::create(
			$user->get_id(),
			$course->get_id(),
			EnrollmentOrigin::free(),
			EnrollmentStatus::active()
		));

		$this->expectException(ConflictException::class);
		$this->expectExceptionMessage('Student is already enrolled in this course');

		$this->use_case->execute($user->get_id(), $course->get_id());
	}

	/**
	 * Test course with closed classes throws ValidationException.
	 *
	 * @return void
	 */
	public function test_course_without_open_classes_throws_validation(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('closed@example.com'), 'Secret@123'));
		$course = $this->create_course('Curso Sem Turma Aberta');
		$this->product_repository->save(Product::create($course->get_id(), true));
		$this->class_repository->save(CourseClass::create($course->get_id(), 'Turma Fechada', null, ClassStatus::in_progress()));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('No open class available for enrollment');

		$this->use_case->execute($user->get_id(), $course->get_id());
	}

	/**
	 * Test full selected class throws ValidationException.
	 *
	 * @return void
	 */
	public function test_full_selected_class_throws_validation(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('full@example.com'), 'Secret@123'));
		$course = $this->create_course('Curso Lotado');
		$this->product_repository->save(Product::create($course->get_id(), true));
		$full_class = $this->class_repository->save(CourseClass::create(
			$course->get_id(),
			'Turma Lotada',
			null,
			ClassStatus::open_enrollment(),
			new EnrollmentLimit(EnrollmentLimit::TYPE_LIMITED, 1)
		));
		$this->enrollment_repository->save(Enrollment::create(
			99,
			$course->get_id(),
			EnrollmentOrigin::free(),
			EnrollmentStatus::active(),
			$full_class->get_id()
		));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Selected class has reached maximum student capacity');

		$this->use_case->execute($user->get_id(), $course->get_id(), $full_class->get_id());
	}

	/**
	 * Create an active course available for sale.
	 *
	 * @param string $title Course title
	 * @return Course
	 */
	private function create_course(string $title): Course
	{
		return $this->course_repository->save(Course::create(
			category_id: 1,
			title: $title,
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			is_available_for_sale: true
		));
	}
}
