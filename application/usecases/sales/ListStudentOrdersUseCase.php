<?php

namespace app\usecases\sales;

use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\domain\sales\repositories\OrderRepositoryInterface;

/**
 * Use case for listing a student's purchase orders and associated charges.
 */
class ListStudentOrdersUseCase
{
	private OrderRepositoryInterface $order_repository;
	private CourseRepositoryInterface $course_repository;
	private ChargeRepositoryInterface $charge_repository;

	/**
	 * Constructor.
	 *
	 * @param OrderRepositoryInterface $order_repository
	 * @param CourseRepositoryInterface $course_repository
	 * @param ChargeRepositoryInterface $charge_repository
	 */
	public function __construct(
		OrderRepositoryInterface $order_repository,
		CourseRepositoryInterface $course_repository,
		ChargeRepositoryInterface $charge_repository
	)
	{
		$this->order_repository = $order_repository;
		$this->course_repository = $course_repository;
		$this->charge_repository = $charge_repository;
	}

	/**
	 * List all orders belonging to a student.
	 *
	 * @param int $user_id Student user ID
	 * @return array<array<string, mixed>>
	 */
	public function execute(int $user_id): array
	{
		$orders = $this->order_repository->find_all_by_user($user_id);
		$items = [];

		foreach ($orders as $order) {
			$courses = [];
			foreach ($order->get_items() as $order_item) {
				$item_course = $this->course_repository->find_by_id($order_item->get_course_id());
				if ($item_course !== null) {
					$courses[] = $item_course;
				}
			}

			$course = $order->get_course_id() !== null
				? $this->course_repository->find_by_id($order->get_course_id())
				: ($courses[0] ?? null);

			if (empty($courses) && $course !== null) {
				$courses[] = $course;
			}

			$charges = $this->charge_repository->find_all_by_order_id((int) $order->get_id());
			$items[] = [
				'order' => $order,
				'course' => $course,
				'courses' => $courses,
				'charges' => $charges,
			];
		}

		return $items;
	}
}
