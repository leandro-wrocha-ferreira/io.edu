<?php

namespace app\usecases\sales;

use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\sales\Cart;
use app\domain\sales\repositories\CartRepositoryInterface;
use DateTime;

/**
 * Use case for updating the selected class of an item in the student's active cart.
 */
class UpdateCartItemClassUseCase
{
	private CartRepositoryInterface $cart_repository;
	private ClassRepositoryInterface $class_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;

	/**
	 * Constructor.
	 *
	 * @param CartRepositoryInterface $cart_repository
	 * @param ClassRepositoryInterface $class_repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 */
	public function __construct(
		CartRepositoryInterface $cart_repository,
		ClassRepositoryInterface $class_repository,
		EnrollmentRepositoryInterface $enrollment_repository
	)
	{
		$this->cart_repository = $cart_repository;
		$this->class_repository = $class_repository;
		$this->enrollment_repository = $enrollment_repository;
	}

	/**
	 * Update the selected class ID for a course present in the active cart.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param int $class_id Selected class ID
	 * @return Cart
	 * @throws NotFoundException When cart item or class is not found
	 * @throws ValidationException When class is closed, full, or belongs to another course
	 */
	public function execute(int $user_id, int $course_id, int $class_id): Cart
	{
		$cart = $this->cart_repository->find_active_by_user($user_id);
		if ($cart === null || !$cart->has_item($course_id)) {
			throw new NotFoundException("Cart item not found");
		}

		$course_class = $this->class_repository->find_by_id($class_id);
		if ($course_class === null) {
			throw new NotFoundException("Course class not found");
		}

		if ($course_class->get_course_id() !== $course_id) {
			throw new ValidationException("Selected class does not belong to the selected course");
		}

		$now = new DateTime();
		if ((string) $course_class->get_status() !== ClassStatus::OPEN_ENROLLMENT) {
			throw new ValidationException("Selected class is not accepting enrollments");
		}
		if ($course_class->get_enrollment_starts_at() !== null && $course_class->get_enrollment_starts_at() > $now) {
			throw new ValidationException("Selected class is not accepting enrollments");
		}
		if ($course_class->get_enrollment_ends_at() !== null && $course_class->get_enrollment_ends_at() < $now) {
			throw new ValidationException("Selected class is not accepting enrollments");
		}

		$limit = $course_class->get_enrollment_limit();
		if ($limit->is_limited() && $limit->get_max_students() !== null) {
			$occupied = $this->enrollment_repository->count_occupied_seats_by_class($class_id);
			if ($occupied >= $limit->get_max_students()) {
				throw new ValidationException("Selected class has reached maximum student capacity");
			}
		}

		$cart->update_item_class($course_id, $class_id);

		return $this->cart_repository->save($cart);
	}
}
