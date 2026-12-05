<?php

namespace app\usecases\sales;

use app\domain\commercial\repositories\ProductRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\finance\repositories\PaymentConfigurationRepositoryInterface;
use app\domain\finance\repositories\PaymentProviderRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\sales\repositories\PaymentCustomerRepositoryInterface;
use DateTime;

/**
 * Use case for assembling the student checkout context for an active course.
 */
class GetCheckoutContextUseCase
{
	private CourseRepositoryInterface $course_repository;
	private ProductRepositoryInterface $product_repository;
	private PaymentConfigurationRepositoryInterface $payment_configuration_repository;
	private PaymentProviderRepositoryInterface $payment_provider_repository;
	private ClassRepositoryInterface $class_repository;
	private PaymentCustomerRepositoryInterface $payment_customer_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;
	private UserRepositoryInterface $user_repository;

	/**
	 * Constructor.
	 *
	 * @param CourseRepositoryInterface $course_repository
	 * @param ProductRepositoryInterface $product_repository
	 * @param PaymentConfigurationRepositoryInterface $payment_configuration_repository
	 * @param PaymentProviderRepositoryInterface $payment_provider_repository
	 * @param ClassRepositoryInterface $class_repository
	 * @param PaymentCustomerRepositoryInterface $payment_customer_repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param UserRepositoryInterface $user_repository
	 */
	public function __construct(
		CourseRepositoryInterface $course_repository,
		ProductRepositoryInterface $product_repository,
		PaymentConfigurationRepositoryInterface $payment_configuration_repository,
		PaymentProviderRepositoryInterface $payment_provider_repository,
		ClassRepositoryInterface $class_repository,
		PaymentCustomerRepositoryInterface $payment_customer_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		UserRepositoryInterface $user_repository
	)
	{
		$this->course_repository = $course_repository;
		$this->product_repository = $product_repository;
		$this->payment_configuration_repository = $payment_configuration_repository;
		$this->payment_provider_repository = $payment_provider_repository;
		$this->class_repository = $class_repository;
		$this->payment_customer_repository = $payment_customer_repository;
		$this->enrollment_repository = $enrollment_repository;
		$this->user_repository = $user_repository;
	}

	/**
	 * Build checkout context or signal redirect to existing pending order.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @return array<string, mixed>
	 * @throws NotFoundException When course, product, or user is not found
	 * @throws ValidationException When course is not eligible for sale
	 * @throws ConflictException When student already has an active enrollment
	 */
	public function execute(int $user_id, int $course_id): array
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
			if ((string) $existing_enrollment->get_status() === EnrollmentStatus::PENDING_PAYMENT && $existing_enrollment->get_order_id() !== null) {
				return [
					'redirect_pending_order_id' => $existing_enrollment->get_order_id(),
				];
			}

			throw new ConflictException("Student is already enrolled in this course");
		}

		$allowed_methods = [];
		if (!$product->is_free()) {
			$config_id = $product->get_payment_configuration_id();
			if ($config_id === null || $config_id <= 0) {
				throw new ValidationException("Course is not available for sale");
			}

			$config = $this->payment_configuration_repository->find_by_id($config_id);
			if ($config === null || !$config->is_active()) {
				throw new ValidationException("Payment configuration not found or inactive");
			}

			$provider_methods = $config->get_allowed_methods();
			if ($config->get_provider_slug() !== null) {
				$provider = $this->payment_provider_repository->find_by_slug($config->get_provider_slug());
				if ($provider === null || !$provider->is_active()) {
					throw new ValidationException("Course is not available for sale");
				}
				$provider_methods = array_values(array_intersect($provider_methods, $provider->get_supported_methods()));
			}

			$allowed_methods = array_values(array_intersect($product->get_payment_methods()->get_methods(), $provider_methods));
			if (empty($allowed_methods)) {
				throw new ValidationException("At least one payment method is required for paid products");
			}
		}

		$open_classes = $this->resolve_open_classes($course_id);
		$total_classes = $this->class_repository->count_by_course_id($course_id);
		if ($total_classes > 0 && empty($open_classes)) {
			throw new ValidationException("No open class available for enrollment");
		}

		$billing_profile = $this->payment_customer_repository->find_latest_by_user($user_id);

		return [
			'redirect_pending_order_id' => null,
			'user' => $user,
			'course' => $course,
			'product' => $product,
			'allowed_methods' => $allowed_methods,
			'open_classes' => $open_classes,
			'billing_profile' => $billing_profile,
		];
	}

	/**
	 * Resolve open classes within enrollment window and remaining capacity.
	 *
	 * @param int $course_id Course ID
	 * @return array<array<string, mixed>>
	 */
	private function resolve_open_classes(int $course_id): array
	{
		$now = new DateTime();
		$classes = $this->class_repository->find_open_by_course_id($course_id);
		$available = [];

		foreach ($classes as $course_class) {
			if ($course_class->get_enrollment_starts_at() !== null && $course_class->get_enrollment_starts_at() > $now) {
				continue;
			}
			if ($course_class->get_enrollment_ends_at() !== null && $course_class->get_enrollment_ends_at() < $now) {
				continue;
			}

			$limit = $course_class->get_enrollment_limit();
			$remaining = null;
			if ($limit->is_limited() && $limit->get_max_students() !== null) {
				$occupied = $this->enrollment_repository->count_occupied_seats_by_class((int) $course_class->get_id());
				$remaining = max(0, $limit->get_max_students() - $occupied);
				if ($remaining <= 0) {
					continue;
				}
			}

			$available[] = [
				'class' => $course_class,
				'remaining_seats' => $remaining,
			];
		}

		return $available;
	}
}
