<?php

namespace app\usecases\sales;

use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\domain\sales\repositories\OrderRepositoryInterface;
use app\domain\sales\repositories\SubscriptionRepositoryInterface;

/**
 * Use case for retrieving a student's order detail, active charges, and enrollment status.
 */
class GetStudentOrderDetailUseCase
{
	private OrderRepositoryInterface $order_repository;
	private ChargeRepositoryInterface $charge_repository;
	private SubscriptionRepositoryInterface $subscription_repository;
	private CourseRepositoryInterface $course_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;

	/**
	 * Constructor.
	 *
	 * @param OrderRepositoryInterface $order_repository
	 * @param ChargeRepositoryInterface $charge_repository
	 * @param SubscriptionRepositoryInterface $subscription_repository
	 * @param CourseRepositoryInterface $course_repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 */
	public function __construct(
		OrderRepositoryInterface $order_repository,
		ChargeRepositoryInterface $charge_repository,
		SubscriptionRepositoryInterface $subscription_repository,
		CourseRepositoryInterface $course_repository,
		EnrollmentRepositoryInterface $enrollment_repository
	)
	{
		$this->order_repository = $order_repository;
		$this->charge_repository = $charge_repository;
		$this->subscription_repository = $subscription_repository;
		$this->course_repository = $course_repository;
		$this->enrollment_repository = $enrollment_repository;
	}

	/**
	 * Fetch full order detail verifying ownership.
	 *
	 * @param int $order_id Order ID
	 * @param int $user_id Authenticated user ID
	 * @param bool $is_admin Whether user has admin bypass
	 * @return array<string, mixed>
	 * @throws NotFoundException When order is not found
	 * @throws ForbiddenException When user does not own the order
	 */
	public function execute(int $order_id, int $user_id, bool $is_admin = false): array
	{
		$order = $this->order_repository->find_by_id($order_id);
		if ($order === null) {
			throw new NotFoundException("Order not found");
		}

		if (!$is_admin && $order->get_user_id() !== $user_id) {
			throw new ForbiddenException("Access forbidden");
		}

		$order_items = $order->get_items();
		$courses = [];
		$courses_by_id = [];
		foreach ($order_items as $order_item) {
			$item_course_id = $order_item->get_course_id();
			if (!isset($courses_by_id[$item_course_id])) {
				$found_course = $this->course_repository->find_by_id($item_course_id);
				if ($found_course !== null) {
					$courses_by_id[$item_course_id] = $found_course;
					$courses[] = $found_course;
				}
			}
		}

		$course = $order->get_course_id() !== null
			? ($courses_by_id[$order->get_course_id()] ?? $this->course_repository->find_by_id($order->get_course_id()))
			: ($courses[0] ?? null);

		$charges = $this->charge_repository->find_all_by_order_id($order_id);
		$subscription = $this->subscription_repository->find_by_order_id($order_id);

		if (empty($charges) && $subscription !== null) {
			$charges = $this->charge_repository->find_all_by_subscription_id((int) $subscription->get_id());
		}

		$enrollments = $this->enrollment_repository->find_all_by_order_id($order_id);
		$enrollment = $enrollments[0] ?? null;

		return [
			'order' => $order,
			'course' => $course,
			'courses' => $courses,
			'courses_by_id' => $courses_by_id,
			'order_items' => $order_items,
			'charges' => $charges,
			'subscription' => $subscription,
			'enrollment' => $enrollment,
			'enrollments' => $enrollments,
		];
	}
}
