<?php

namespace app\usecases\sales;

use app\domain\commercial\repositories\ProductRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\finance\repositories\PaymentConfigurationRepositoryInterface;
use app\domain\finance\repositories\PaymentProviderRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\sales\repositories\CartRepositoryInterface;
use app\domain\sales\repositories\PaymentCustomerRepositoryInterface;
use DateTime;

/**
 * Use case for assembling the full shopping cart and checkout context for a student.
 */
class GetCartContextUseCase
{
	private CartRepositoryInterface $cart_repository;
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
	 * @param CartRepositoryInterface $cart_repository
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
		CartRepositoryInterface $cart_repository,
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
		$this->cart_repository = $cart_repository;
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
	 * Build enriched shopping cart context with pricing, open classes, grouping, and payment compatibility.
	 *
	 * @param int $user_id Student user ID
	 * @param bool $require_compatible_payment Whether to throw ValidationException on incompatible payment methods
	 * @return array<string, mixed>
	 * @throws NotFoundException When user is not found
	 * @throws ValidationException When paid items do not share a compatible payment method
	 */
	public function execute(int $user_id, bool $require_compatible_payment = true): array
	{
		$user = $this->user_repository->find_by_id($user_id);
		if ($user === null) {
			throw new NotFoundException("User not found");
		}

		$cart = $this->cart_repository->find_active_by_user($user_id);
		$billing_profile = $this->payment_customer_repository->find_latest_by_user($user_id);

		if ($cart === null || $cart->is_empty()) {
			return [
				'user' => $user,
				'cart' => $cart,
				'items' => [],
				'groups' => [],
				'subtotal_in_cents' => 0,
				'one_time_paid_total_in_cents' => 0,
				'currency' => 'BRL',
				'total_items' => 0,
				'allowed_methods' => [],
				'max_installments' => 1,
				'has_paid_items' => false,
				'has_subscription_items' => false,
				'has_free_items' => false,
				'has_class_selection_pending' => false,
				'has_unavailable_items' => false,
				'payment_compatible' => true,
				'payment_incompatibility_message' => null,
				'billing_profile' => $billing_profile,
			];
		}

		$enriched_items = [];
		$groups = [];
		$subtotal_in_cents = 0;
		$one_time_paid_total_in_cents = 0;
		$has_paid_items = false;
		$has_subscription_items = false;
		$has_free_items = false;
		$has_class_selection_pending = false;
		$has_unavailable_items = false;
		$intersected_methods = null;
		$min_one_time_installments = null;
		$payment_compatible = true;
		$incompatibility_reason = null;

		foreach ($cart->get_items() as $cart_item) {
			$course_id = $cart_item->get_course_id();
			$course = $this->course_repository->find_by_id($course_id);
			$product = $this->product_repository->find_by_course_id($course_id);
			$open_classes = $this->resolve_open_classes($course_id);
			$total_classes = $this->class_repository->count_by_course_id($course_id);
			$existing_enrollment = $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id);

			$selected_class = null;
			if ($cart_item->get_class_id() !== null) {
				foreach ($open_classes as $class_entry) {
					if ((int) $class_entry['class']->get_id() === $cart_item->get_class_id()) {
						$selected_class = $class_entry['class'];
						break;
					}
				}
			}

			$item_error = null;
			$is_available = true;
			$pending_order_id = null;

			if ($course === null || !$course->get_status()->is_active() || !$course->is_available_for_sale() || $product === null) {
				$is_available = false;
				$item_error = 'Course is not available for sale';
				$has_unavailable_items = true;
			} elseif ($existing_enrollment !== null) {
				$is_available = false;
				$item_error = 'Student is already enrolled in this course';
				if ((string) $existing_enrollment->get_status() === EnrollmentStatus::PENDING_PAYMENT) {
					$pending_order_id = $existing_enrollment->get_order_id();
				}
				$has_unavailable_items = true;
			} elseif ($total_classes > 0 && empty($open_classes)) {
				$is_available = false;
				$item_error = 'No open class available for enrollment';
				$has_unavailable_items = true;
			} elseif ($total_classes > 0 && $selected_class === null) {
				$has_class_selection_pending = true;
				if ($cart_item->get_class_id() !== null) {
					$item_error = 'Selected class is not accepting enrollments';
				}
			}

			$unit_price_cents = ($product !== null && !$product->is_free() && $product->get_price() !== null)
				? $product->get_price()->get_cents()
				: 0;
			$subtotal_in_cents += $unit_price_cents;

			$item_methods = [];
			$config = null;

			if ($product !== null) {
				if ($product->is_free()) {
					$has_free_items = true;
					$group_key = 'free';
					$group_type = 'free';
					$config_id = null;
				} else {
					$has_paid_items = true;
					$item_methods = $this->resolve_product_allowed_methods($product, $config);
					if (empty($item_methods)) {
						$payment_compatible = false;
						$incompatibility_reason = 'Cart items do not share a compatible payment method';
					} else {
						$intersected_methods = $intersected_methods === null
							? $item_methods
							: array_values(array_intersect($intersected_methods, $item_methods));
						if (empty($intersected_methods)) {
							$payment_compatible = false;
							$incompatibility_reason = 'Cart items do not share a compatible payment method';
						}
					}

					if ($product->get_billing_model()->is_subscription()) {
						$has_subscription_items = true;
						$group_key = 'subscription:' . $course_id;
						$group_type = 'subscription';
						$config_id = $product->get_payment_configuration_id();
					} else {
						$one_time_paid_total_in_cents += $unit_price_cents;
						$config_id = (int) $product->get_payment_configuration_id();
						$group_key = 'one_time:' . $config_id;
						$group_type = 'one_time';
						$product_installments = $product->get_max_installments()->get_value();
						$min_one_time_installments = $min_one_time_installments === null
							? $product_installments
							: min($min_one_time_installments, $product_installments);
					}
				}

				if (!isset($groups[$group_key])) {
					$groups[$group_key] = [
						'key' => $group_key,
						'type' => $group_type,
						'payment_configuration_id' => $config_id,
						'payment_configuration_name' => $config !== null ? $config->get_name() : null,
						'subtotal_in_cents' => 0,
						'max_installments' => $group_type === 'one_time' ? $product->get_max_installments()->get_value() : 1,
						'allowed_methods' => $group_type === 'free' ? ['free'] : $item_methods,
						'items' => [],
					];
				} elseif ($group_type === 'one_time') {
					$groups[$group_key]['max_installments'] = min(
						$groups[$group_key]['max_installments'],
						$product->get_max_installments()->get_value()
					);
					$groups[$group_key]['allowed_methods'] = array_values(array_intersect(
						$groups[$group_key]['allowed_methods'],
						$item_methods
					));
				}

				$groups[$group_key]['subtotal_in_cents'] += $unit_price_cents;
			}

			$enriched_entry = [
				'cart_item' => $cart_item,
				'course' => $course,
				'product' => $product,
				'open_classes' => $open_classes,
				'total_classes' => $total_classes,
				'selected_class' => $selected_class,
				'amount_in_cents' => $unit_price_cents,
				'allowed_methods' => $item_methods,
				'is_available' => $is_available,
				'error' => $item_error,
				'pending_order_id' => $pending_order_id,
			];

			$enriched_items[] = $enriched_entry;
			if ($product !== null && isset($group_key)) {
				$groups[$group_key]['items'][] = $enriched_entry;
			}
		}

		if ($has_paid_items && (!$payment_compatible || empty($intersected_methods))) {
			$payment_compatible = false;
			$incompatibility_reason = 'Cart items do not share a compatible payment method';
			if ($require_compatible_payment) {
				throw new ValidationException("Cart items do not share a compatible payment method");
			}
		}

		$effective_max_installments = 1;
		if (!$has_subscription_items && $min_one_time_installments !== null) {
			$effective_max_installments = max(1, $min_one_time_installments);
		}

		return [
			'user' => $user,
			'cart' => $cart,
			'items' => $enriched_items,
			'groups' => array_values($groups),
			'subtotal_in_cents' => $subtotal_in_cents,
			'one_time_paid_total_in_cents' => $one_time_paid_total_in_cents,
			'currency' => 'BRL',
			'total_items' => count($enriched_items),
			'allowed_methods' => $has_paid_items ? ($intersected_methods ?? []) : [],
			'max_installments' => $effective_max_installments,
			'has_paid_items' => $has_paid_items,
			'has_subscription_items' => $has_subscription_items,
			'has_free_items' => $has_free_items,
			'has_class_selection_pending' => $has_class_selection_pending,
			'has_unavailable_items' => $has_unavailable_items,
			'payment_compatible' => $payment_compatible,
			'payment_incompatibility_message' => $incompatibility_reason,
			'billing_profile' => $billing_profile,
		];
	}

	/**
	 * Resolve allowed payment methods for a paid product intersecting configuration and provider capabilities.
	 *
	 * @param \app\domain\commercial\Product $product Commercial product
	 * @param \app\domain\finance\PaymentConfiguration|null $resolved_config Output reference for configuration
	 * @return array<string>
	 */
	private function resolve_product_allowed_methods($product, ?object &$resolved_config = null): array
	{
		$config_id = $product->get_payment_configuration_id();
		if ($config_id === null || $config_id <= 0) {
			return [];
		}

		$config = $this->payment_configuration_repository->find_by_id($config_id);
		if ($config === null || !$config->is_active()) {
			return [];
		}

		$resolved_config = $config;
		$provider_methods = $config->get_allowed_methods();

		if ($config->get_provider_slug() !== null) {
			$provider = $this->payment_provider_repository->find_by_slug($config->get_provider_slug());
			if ($provider === null || !$provider->is_active()) {
				return [];
			}
			$provider_methods = array_values(array_intersect($provider_methods, $provider->get_supported_methods()));
		}

		return array_values(array_intersect($product->get_payment_methods()->get_methods(), $provider_methods));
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
