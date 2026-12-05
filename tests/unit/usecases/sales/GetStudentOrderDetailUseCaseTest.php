<?php

namespace tests\unit\usecases\sales;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseStatus;
use app\domain\exceptions\ForbiddenException;
use app\domain\sales\Order;
use app\usecases\sales\GetStudentOrderDetailUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockChargeRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockOrderRepository;
use tests\unit\mocks\repositories\MockSubscriptionRepository;

/**
 * Unit tests for GetStudentOrderDetailUseCase.
 */
class GetStudentOrderDetailUseCaseTest extends TestCase
{
	private MockOrderRepository $order_repository;
	private MockChargeRepository $charge_repository;
	private MockSubscriptionRepository $subscription_repository;
	private MockCourseRepository $course_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private GetStudentOrderDetailUseCase $use_case;

	protected function setUp(): void
	{
		$this->order_repository = new MockOrderRepository();
		$this->charge_repository = new MockChargeRepository();
		$this->subscription_repository = new MockSubscriptionRepository();
		$this->course_repository = new MockCourseRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->use_case = new GetStudentOrderDetailUseCase(
			$this->order_repository,
			$this->charge_repository,
			$this->subscription_repository,
			$this->course_repository,
			$this->enrollment_repository
		);
	}

	/**
	 * Test owner retrieves order detail.
	 *
	 * @return void
	 */
	public function test_owner_retrieves_order_detail(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso', status: CourseStatus::ACTIVE));
		$order = $this->order_repository->save(Order::create('ORD-1', 'idem-1', 10, $course->get_id(), 1, 'one_time', 'pix', 9990));

		$detail = $this->use_case->execute($order->get_id(), 10, false);
		$this->assertSame('ORD-1', $detail['order']->get_reference_id());
	}

	/**
	 * Test non-owner is forbidden.
	 *
	 * @return void
	 */
	public function test_non_owner_is_forbidden(): void
	{
		$order = $this->order_repository->save(Order::create('ORD-2', 'idem-2', 10, 1, 1, 'one_time', 'pix', 9990));

		$this->expectException(ForbiddenException::class);
		$this->use_case->execute($order->get_id(), 99, false);
	}
}
