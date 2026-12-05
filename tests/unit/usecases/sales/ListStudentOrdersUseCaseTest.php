<?php

namespace tests\unit\usecases\sales;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseStatus;
use app\domain\sales\Order;
use app\usecases\sales\ListStudentOrdersUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockChargeRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockOrderRepository;

/**
 * Unit tests for ListStudentOrdersUseCase.
 */
class ListStudentOrdersUseCaseTest extends TestCase
{
	private MockOrderRepository $order_repository;
	private MockCourseRepository $course_repository;
	private MockChargeRepository $charge_repository;
	private ListStudentOrdersUseCase $use_case;

	protected function setUp(): void
	{
		$this->order_repository = new MockOrderRepository();
		$this->course_repository = new MockCourseRepository();
		$this->charge_repository = new MockChargeRepository();
		$this->use_case = new ListStudentOrdersUseCase($this->order_repository, $this->course_repository, $this->charge_repository);
	}

	/**
	 * Test listing orders filtered by student user ID.
	 *
	 * @return void
	 */
	public function test_lists_orders_for_student(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso A', status: CourseStatus::ACTIVE));
		$this->order_repository->save(Order::create('ORD-1', 'idem-1', 10, $course->get_id(), 1, 'one_time', 'pix', 9990));
		$this->order_repository->save(Order::create('ORD-2', 'idem-2', 20, $course->get_id(), 1, 'one_time', 'pix', 9990));

		$items = $this->use_case->execute(10);

		$this->assertCount(1, $items);
		$this->assertSame('ORD-1', $items[0]['order']->get_reference_id());
	}
}
