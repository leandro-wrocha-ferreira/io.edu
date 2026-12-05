<?php

namespace tests\unit\usecases\sales;

use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\sales\Cart;
use app\usecases\sales\UpdateCartItemClassUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCartRepository;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for UpdateCartItemClassUseCase.
 */
class UpdateCartItemClassUseCaseTest extends TestCase
{
	private MockCartRepository $cart_repository;
	private MockClassRepository $class_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private UpdateCartItemClassUseCase $use_case;

	/**
	 * Set up test dependencies.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->cart_repository = new MockCartRepository();
		$this->class_repository = new MockClassRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->use_case = new UpdateCartItemClassUseCase(
			$this->cart_repository,
			$this->class_repository,
			$this->enrollment_repository
		);
	}

	/**
	 * Test updating class on an existing cart item succeeds.
	 *
	 * @return void
	 */
	public function test_updates_class_for_existing_cart_item(): void
	{
		$cart = Cart::create(10);
		$cart->add_item(5, 20, null);
		$this->cart_repository->save($cart);

		$open_class = $this->class_repository->save(CourseClass::create(5, 'Turma B', null, ClassStatus::open_enrollment()));

		$updated = $this->use_case->execute(10, 5, $open_class->get_id());

		$this->assertSame($open_class->get_id(), $updated->find_item(5)->get_class_id());
	}

	/**
	 * Test missing cart item throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_missing_cart_item_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Cart item not found');

		$this->use_case->execute(10, 99, 1);
	}

	/**
	 * Test class belonging to different course throws ValidationException.
	 *
	 * @return void
	 */
	public function test_class_from_other_course_throws_validation(): void
	{
		$cart = Cart::create(10);
		$cart->add_item(5, 20, null);
		$this->cart_repository->save($cart);

		$other_class = $this->class_repository->save(CourseClass::create(77, 'Turma Outro Curso', null, ClassStatus::open_enrollment()));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Selected class does not belong to the selected course');

		$this->use_case->execute(10, 5, $other_class->get_id());
	}

	/**
	 * Test closed class throws ValidationException.
	 *
	 * @return void
	 */
	public function test_closed_class_throws_validation(): void
	{
		$cart = Cart::create(10);
		$cart->add_item(5, 20, null);
		$this->cart_repository->save($cart);

		$closed_class = $this->class_repository->save(CourseClass::create(5, 'Turma Encerrada', null, ClassStatus::in_progress()));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Selected class is not accepting enrollments');

		$this->use_case->execute(10, 5, $closed_class->get_id());
	}

	/**
	 * Test full class throws ValidationException.
	 *
	 * @return void
	 */
	public function test_full_class_throws_validation(): void
	{
		$cart = Cart::create(10);
		$cart->add_item(5, 20, null);
		$this->cart_repository->save($cart);

		$full_class = $this->class_repository->save(CourseClass::create(
			5,
			'Turma Cheia',
			null,
			ClassStatus::open_enrollment(),
			new EnrollmentLimit(EnrollmentLimit::TYPE_LIMITED, 1)
		));
		$this->enrollment_repository->save(Enrollment::create(99, 5, EnrollmentOrigin::free(), EnrollmentStatus::active(), $full_class->get_id()));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Selected class has reached maximum student capacity');

		$this->use_case->execute(10, 5, $full_class->get_id());
	}
}
