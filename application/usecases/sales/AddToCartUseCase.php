<?php

namespace app\usecases\sales;

use app\domain\commercial\repositories\ProductRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\sales\Cart;
use app\domain\sales\repositories\CartRepositoryInterface;
use DateTime;

/**
 * Use case for adding a course (and optional class) to the student's active shopping cart.
 */
class AddToCartUseCase
{
	private CartRepositoryInterface $cart_repository;
	private CourseRepositoryInterface $course_repository;
	private ProductRepositoryInterface $product_repository;
	private ClassRepositoryInterface $class_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;
	private UserRepositoryInterface $user_repository;

	/**
	 * Constructor.
	 *
	 * @param CartRepositoryInterface $cart_repository
	 * @param CourseRepositoryInterface $course_repository
	 * @param ProductRepositoryInterface $product_repository
	 * @param ClassRepositoryInterface $class_repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param UserRepositoryInterface $user_repository
	 */
	public function __construct(
		CartRepositoryInterface $cart_repository,
		CourseRepositoryInterface $course_repository,
		ProductRepositoryInterface $product_repository,
		ClassRepositoryInterface $class_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		UserRepositoryInterface $user_repository
	)
	{
		$this->cart_repository = $cart_repository;
		$this->course_repository = $course_repository;
		$this->product_repository = $product_repository;
		$this->class_repository = $class_repository;
		$this->enrollment_repository = $enrollment_repository;
		$this->user_repository = $user_repository;
	}

	/**
	 * Add or update a course item inside the student's active cart.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param int|null $class_id Optional class ID
	 * @return Cart
	 * @throws NotFoundException When user, course, or class is not found
	 * @throws ValidationException When course/product/class is ineligible
	 * @throws ConflictException When student already has an active or pending enrollment
	 */
	public function execute(int $user_id, int $course_id, ?int $class_id = null): Cart
	{
		$user = $this->user_repository->find_by_id($user_id);
		if ($user === null) {
			throw new NotFoundException("User not found");
		}

		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null) {
			throw new NotFoundException("Course not found");
		}

		if (!$course->get_status()->is_active() || !$course->is_available_for_sale()) {
			throw new ValidationException("Course is not available for sale");
		}

		$product = $this->product_repository->find_by_course_id($course_id);
		if ($product === null) {
			throw new ValidationException("Course is not available for sale");
		}

		$existing_enrollment = $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id);
		if ($existing_enrollment !== null) {
			$errors = [];
			if ((string) $existing_enrollment->get_status() === EnrollmentStatus::PENDING_PAYMENT && $existing_enrollment->get_order_id() !== null) {
				$errors['pending_order_id'] = (int) $existing_enrollment->get_order_id();
			}
			throw new ConflictException("Student is already enrolled in this course", $errors);
		}

		$resolved_class_id = $this->resolve_and_validate_class_id($course_id, $class_id);

		$cart = $this->cart_repository->find_active_by_user($user_id);
		if ($cart === null) {
			$cart = Cart::create($user_id);
		}

		$cart->add_item($course_id, (int) $product->get_id(), $resolved_class_id);

		return $this->cart_repository->save($cart);
	}

	/**
	 * Validate class eligibility or auto-select when a single open class is available.
	 *
	 * @param int $course_id Course ID
	 * @param int|null $class_id Requested class ID
	 * @return int|null
	 * @throws NotFoundException
	 * @throws ValidationException
	 */
	private function resolve_and_validate_class_id(int $course_id, ?int $class_id): ?int
	{
		$normalized_class_id = ($class_id !== null && $class_id > 0) ? $class_id : null;
		$now = new DateTime();

		if ($normalized_class_id !== null) {
			$course_class = $this->class_repository->find_by_id($normalized_class_id);
			if ($course_class === null || $course_class->get_course_id() !== $course_id) {
				throw new NotFoundException("Course class not found");
			}

			if (!$this->is_class_open_for_enrollment($course_class, $now)) {
				throw new ValidationException("Selected class is not accepting enrollments");
			}

			if (!$this->has_remaining_seats($course_class)) {
				throw new ValidationException("Selected class has reached maximum student capacity");
			}

			return $normalized_class_id;
		}

		$total_classes = $this->class_repository->count_by_course_id($course_id);
		if ($total_classes === 0) {
			return null;
		}

		$open_classes = $this->filter_available_classes($this->class_repository->find_open_by_course_id($course_id), $now);
		if (empty($open_classes)) {
			throw new ValidationException("No open class available for enrollment");
		}

		if (count($open_classes) === 1) {
			return (int) $open_classes[0]->get_id();
		}

		return null;
	}

	/**
	 * Filter classes currently open and with available capacity.
	 *
	 * @param array<\app\domain\course_class\CourseClass> $classes Candidate classes
	 * @param DateTime $now Current timestamp
	 * @return array<\app\domain\course_class\CourseClass>
	 */
	private function filter_available_classes(array $classes, DateTime $now): array
	{
		$available = [];
		foreach ($classes as $course_class) {
			if (!$this->is_class_open_for_enrollment($course_class, $now)) {
				continue;
			}
			if (!$this->has_remaining_seats($course_class)) {
				continue;
			}
			$available[] = $course_class;
		}

		return $available;
	}

	/**
	 * Check whether class status and enrollment dates allow enrollment.
	 *
	 * @param \app\domain\course_class\CourseClass $course_class CourseClass entity
	 * @param DateTime $now Current timestamp
	 * @return bool
	 */
	private function is_class_open_for_enrollment($course_class, DateTime $now): bool
	{
		if ((string) $course_class->get_status() !== ClassStatus::OPEN_ENROLLMENT) {
			return false;
		}
		if ($course_class->get_enrollment_starts_at() !== null && $course_class->get_enrollment_starts_at() > $now) {
			return false;
		}
		if ($course_class->get_enrollment_ends_at() !== null && $course_class->get_enrollment_ends_at() < $now) {
			return false;
		}

		return true;
	}

	/**
	 * Check whether class has available seats.
	 *
	 * @param \app\domain\course_class\CourseClass $course_class CourseClass entity
	 * @return bool
	 */
	private function has_remaining_seats($course_class): bool
	{
		$limit = $course_class->get_enrollment_limit();
		if (!$limit->is_limited() || $limit->get_max_students() === null) {
			return true;
		}

		$occupied = $this->enrollment_repository->count_occupied_seats_by_class((int) $course_class->get_id());
		return $occupied < $limit->get_max_students();
	}
}
