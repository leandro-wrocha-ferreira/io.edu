<?php

namespace app\usecases\sales;

use app\domain\commercial\repositories\ProductPriceVersionRepositoryInterface;
use app\domain\commercial\repositories\ProductRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\finance\PaymentAccount;
use app\domain\finance\PaymentConfiguration;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;
use app\domain\finance\repositories\PaymentAccountRepositoryInterface;
use app\domain\finance\repositories\PaymentConfigurationRepositoryInterface;
use app\domain\finance\repositories\PaymentCredentialRepositoryInterface;
use app\domain\finance\repositories\PaymentProviderRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\sales\Cart;
use app\domain\sales\Charge;
use app\domain\sales\Order;
use app\domain\sales\OrderItem;
use app\domain\sales\PaymentCustomer;
use app\domain\sales\ports\PaymentGatewayPortInterface;
use app\domain\sales\repositories\CartRepositoryInterface;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\domain\sales\repositories\OrderItemRepositoryInterface;
use app\domain\sales\repositories\OrderRepositoryInterface;
use app\domain\sales\repositories\PaymentCustomerRepositoryInterface;
use app\domain\sales\repositories\SubscriptionCycleRepositoryInterface;
use app\domain\sales\repositories\SubscriptionRepositoryInterface;
use app\domain\sales\Subscription;
use app\domain\sales\SubscriptionCycle;
use app\domain\sales\value_objects\ChargeStatus;
use app\domain\sales\value_objects\CpfCnpj;
use app\domain\sales\value_objects\CycleStatus;
use app\domain\sales\value_objects\OrderStatus;
use app\domain\sales\value_objects\SubscriptionStatus;
use app\infrastructure\database\TransactionInterface;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\CreateEnrollmentWithSnapshotUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use DateTime;

/**
 * Use case orchestrating multi-item shopping cart checkout in 3 safe phases.
 */
class CheckoutCartUseCase
{
	private TransactionInterface $transaction;
	private CartRepositoryInterface $cart_repository;
	private OrderRepositoryInterface $order_repository;
	private OrderItemRepositoryInterface $order_item_repository;
	private CourseRepositoryInterface $course_repository;
	private ProductRepositoryInterface $product_repository;
	private ProductPriceVersionRepositoryInterface $price_version_repository;
	private PaymentConfigurationRepositoryInterface $payment_configuration_repository;
	private PaymentAccountRepositoryInterface $payment_account_repository;
	private PaymentCredentialRepositoryInterface $payment_credential_repository;
	private PaymentProviderRepositoryInterface $payment_provider_repository;
	private PaymentCustomerRepositoryInterface $payment_customer_repository;
	private SubscriptionRepositoryInterface $subscription_repository;
	private SubscriptionCycleRepositoryInterface $cycle_repository;
	private ChargeRepositoryInterface $charge_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;
	private UserRepositoryInterface $user_repository;
	private PaymentGatewayPortInterface $gateway_port;
	private CreateEnrollmentWithSnapshotUseCase $create_enrollment_use_case;
	private ActivateEnrollmentUseCase $activate_enrollment_use_case;
	private UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case;

	/**
	 * Constructor.
	 *
	 * @param TransactionInterface $transaction
	 * @param CartRepositoryInterface $cart_repository
	 * @param OrderRepositoryInterface $order_repository
	 * @param OrderItemRepositoryInterface $order_item_repository
	 * @param CourseRepositoryInterface $course_repository
	 * @param ProductRepositoryInterface $product_repository
	 * @param ProductPriceVersionRepositoryInterface $price_version_repository
	 * @param PaymentConfigurationRepositoryInterface $payment_configuration_repository
	 * @param PaymentAccountRepositoryInterface $payment_account_repository
	 * @param PaymentCredentialRepositoryInterface $payment_credential_repository
	 * @param PaymentProviderRepositoryInterface $payment_provider_repository
	 * @param PaymentCustomerRepositoryInterface $payment_customer_repository
	 * @param SubscriptionRepositoryInterface $subscription_repository
	 * @param SubscriptionCycleRepositoryInterface $cycle_repository
	 * @param ChargeRepositoryInterface $charge_repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param UserRepositoryInterface $user_repository
	 * @param PaymentGatewayPortInterface $gateway_port
	 * @param CreateEnrollmentWithSnapshotUseCase $create_enrollment_use_case
	 * @param ActivateEnrollmentUseCase $activate_enrollment_use_case
	 * @param UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case
	 */
	public function __construct(
		TransactionInterface $transaction,
		CartRepositoryInterface $cart_repository,
		OrderRepositoryInterface $order_repository,
		OrderItemRepositoryInterface $order_item_repository,
		CourseRepositoryInterface $course_repository,
		ProductRepositoryInterface $product_repository,
		ProductPriceVersionRepositoryInterface $price_version_repository,
		PaymentConfigurationRepositoryInterface $payment_configuration_repository,
		PaymentAccountRepositoryInterface $payment_account_repository,
		PaymentCredentialRepositoryInterface $payment_credential_repository,
		PaymentProviderRepositoryInterface $payment_provider_repository,
		PaymentCustomerRepositoryInterface $payment_customer_repository,
		SubscriptionRepositoryInterface $subscription_repository,
		SubscriptionCycleRepositoryInterface $cycle_repository,
		ChargeRepositoryInterface $charge_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		UserRepositoryInterface $user_repository,
		PaymentGatewayPortInterface $gateway_port,
		CreateEnrollmentWithSnapshotUseCase $create_enrollment_use_case,
		ActivateEnrollmentUseCase $activate_enrollment_use_case,
		UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case
	)
	{
		$this->transaction = $transaction;
		$this->cart_repository = $cart_repository;
		$this->order_repository = $order_repository;
		$this->order_item_repository = $order_item_repository;
		$this->course_repository = $course_repository;
		$this->product_repository = $product_repository;
		$this->price_version_repository = $price_version_repository;
		$this->payment_configuration_repository = $payment_configuration_repository;
		$this->payment_account_repository = $payment_account_repository;
		$this->payment_credential_repository = $payment_credential_repository;
		$this->payment_provider_repository = $payment_provider_repository;
		$this->payment_customer_repository = $payment_customer_repository;
		$this->subscription_repository = $subscription_repository;
		$this->cycle_repository = $cycle_repository;
		$this->charge_repository = $charge_repository;
		$this->enrollment_repository = $enrollment_repository;
		$this->user_repository = $user_repository;
		$this->gateway_port = $gateway_port;
		$this->create_enrollment_use_case = $create_enrollment_use_case;
		$this->activate_enrollment_use_case = $activate_enrollment_use_case;
		$this->update_enrollment_status_use_case = $update_enrollment_status_use_case;
	}

	/**
	 * Execute the consolidated cart checkout in 3 safe phases (DB prepare -> Gateway HTTP -> DB finalize).
	 *
	 * @param int $user_id Student user ID
	 * @param array<string, mixed> $input Checkout submission payload
	 * @return array{checkout_batch_reference: string, orders: array<Order>, order: ?Order, enrollments: array<Enrollment>}
	 * @throws NotFoundException
	 * @throws ValidationException
	 * @throws ConflictException
	 */
	public function execute(int $user_id, array $input): array
	{
		$idempotency_key = trim((string) ($input['idempotency_key'] ?? ''));
		if ($idempotency_key === '') {
			$idempotency_key = $this->generate_uuid_v4();
		}

		$batch_reference = $this->derive_batch_reference($user_id, $idempotency_key);
		$existing_orders = $this->order_repository->find_by_batch_reference($batch_reference);
		if (empty($existing_orders)) {
			$existing_single = $this->order_repository->find_by_idempotency_key($idempotency_key);
			if ($existing_single !== null) {
				$existing_orders = [$existing_single];
			}
		}

		if (!empty($existing_orders)) {
			return $this->build_result_from_orders($existing_orders, $batch_reference);
		}

		$user = $this->user_repository->find_by_id($user_id);
		if ($user === null) {
			throw new NotFoundException("User not found");
		}

		$cart = $this->cart_repository->find_active_by_user($user_id);
		if ($cart === null || $cart->is_empty()) {
			throw new ValidationException("Cart is empty");
		}

		$items_data = $this->load_and_validate_cart_items($user_id, $cart);
		$groups = $this->group_checkout_items($items_data);

		$has_paid_groups = $this->has_paid_groups($groups);
		$payment_method = 'free';
		$installments = 1;
		$document = null;
		$billing_details = [];
		$financial_stacks = [];

		if ($has_paid_groups) {
			$payment_method = strtolower(trim((string) ($input['payment_method'] ?? '')));
			$installments = (int) ($input['installments'] ?? 1);

			$financial_stacks = $this->resolve_and_validate_payment_stacks($groups, $payment_method, $installments);

			$document = new CpfCnpj((string) ($input['document'] ?? ''));
			$billing_details = [
				'mobile_phone' => trim((string) ($input['mobile_phone'] ?? '')),
				'postal_code' => trim((string) ($input['postal_code'] ?? '')),
				'street' => trim((string) ($input['street'] ?? '')),
				'address_number' => trim((string) ($input['address_number'] ?? '')),
				'address_complement' => trim((string) ($input['address_complement'] ?? '')),
				'neighborhood' => trim((string) ($input['neighborhood'] ?? '')),
			];

			if ($payment_method === 'credit_card') {
				$this->validate_credit_card_input(
					$input,
					$billing_details['mobile_phone'],
					$billing_details['postal_code'],
					$billing_details['address_number']
				);
			}
		}

		// Phase 1: Atomic DB prepare across all groups (no external HTTP calls)
		$prepared = $this->execute_phase_one(
			$user_id,
			$cart,
			$groups,
			$financial_stacks,
			$has_paid_groups,
			$payment_method,
			$installments,
			$document,
			$billing_details,
			$idempotency_key,
			$batch_reference
		);

		$completed_orders = $prepared['free_orders'];
		$completed_enrollments = $prepared['free_enrollments'];
		$cart = $prepared['cart'];
		$paid_groups = $prepared['paid_groups'];
		$customers_by_account = $prepared['customers_by_account'];

		if (empty($paid_groups)) {
			return [
				'checkout_batch_reference' => $batch_reference,
				'orders' => $completed_orders,
				'order' => $completed_orders[0] ?? null,
				'enrollments' => $completed_enrollments,
			];
		}

		// Phase 2 & 3: Execute gateway HTTP call outside DB lock, then short atomic DB finalize per group
		foreach ($paid_groups as $group_index => $prepared_group) {
			/** @var Order $order */
			$order = $prepared_group['order'];
			/** @var array<string, mixed> $stack */
			$stack = $prepared_group['financial_stack'];
			/** @var PaymentAccount $account */
			$account = $stack['account'];
			$account_id = (int) $account->get_id();
			/** @var PaymentCustomer $customer */
			$customer = $customers_by_account[$account_id];

			$gateway_payload = $this->build_gateway_payload(
				$user_id,
				$user->get_name(),
				(string) $user->get_email(),
				$prepared_group,
				$customer,
				$payment_method,
				$installments,
				$input
			);

			try {
				if ($prepared_group['type'] === 'subscription') {
					$product = $prepared_group['items'][0]['product'];
					$gateway_payload['interval'] = (string) $product->get_subscription_interval();
					$gateway_payload['max_cycles'] = $product->get_max_billing_cycles();
					$gateway_result = $this->gateway_port->create_subscription(
						$stack['provider'],
						$account,
						$stack['credential'],
						$gateway_payload
					);
				} else {
					$gateway_result = $this->gateway_port->create_one_off_order(
						$stack['provider'],
						$account,
						$stack['credential'],
						$gateway_payload
					);
				}
			} catch (\Throwable $throwable) {
				$this->compensate_failed_groups($paid_groups, $group_index, $throwable->getMessage());
				throw $throwable;
			}

			$finalized = $this->finalize_paid_group(
				$prepared_group,
				$customer,
				$gateway_result,
				$cart
			);

			$completed_orders[] = $finalized['order'];
			foreach ($finalized['enrollments'] as $activated_enrollment) {
				$completed_enrollments[] = $activated_enrollment;
			}
			$cart = $finalized['cart'];
			$customers_by_account[$account_id] = $finalized['customer'];
		}

		return [
			'checkout_batch_reference' => $batch_reference,
			'orders' => $completed_orders,
			'order' => $completed_orders[0] ?? null,
			'enrollments' => $completed_enrollments,
		];
	}

	/**
	 * Load and validate each cart item's course, product, and enrollment status.
	 *
	 * @param int $user_id Student user ID
	 * @param Cart $cart Active cart entity
	 * @return array<int, array<string, mixed>>
	 * @throws NotFoundException
	 * @throws ValidationException
	 * @throws ConflictException
	 */
	private function load_and_validate_cart_items(int $user_id, Cart $cart): array
	{
		$items_data = [];
		foreach ($cart->get_items() as $cart_item) {
			$course_id = $cart_item->get_course_id();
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
				throw new ConflictException("Student is already enrolled in this course");
			}

			$items_data[] = [
				'cart_item' => $cart_item,
				'course' => $course,
				'product' => $product,
			];
		}

		return $items_data;
	}

	/**
	 * Group items into free, one-time by payment configuration, and individual subscription groups.
	 *
	 * @param array<int, array<string, mixed>> $items_data Validated cart items
	 * @return array<int, array<string, mixed>>
	 */
	private function group_checkout_items(array $items_data): array
	{
		$free_items = [];
		$one_time_groups = [];
		$subscription_groups = [];

		foreach ($items_data as $item_entry) {
			$product = $item_entry['product'];
			$course = $item_entry['course'];

			if ($product->is_free()) {
				$free_items[] = $item_entry;
				continue;
			}

			if ($product->get_billing_model()->is_subscription()) {
				$subscription_groups[] = [
					'type' => 'subscription',
					'payment_configuration_id' => (int) $product->get_payment_configuration_id(),
					'items' => [$item_entry],
				];
				continue;
			}

			$config_id = (int) $product->get_payment_configuration_id();
			if (!isset($one_time_groups[$config_id])) {
				$one_time_groups[$config_id] = [
					'type' => 'one_time',
					'payment_configuration_id' => $config_id,
					'items' => [],
				];
			}
			$one_time_groups[$config_id]['items'][] = $item_entry;
		}

		$groups = [];
		if (!empty($free_items)) {
			$groups[] = [
				'type' => 'free',
				'payment_configuration_id' => null,
				'items' => $free_items,
			];
		}

		foreach ($one_time_groups as $one_time_group) {
			$groups[] = $one_time_group;
		}

		foreach ($subscription_groups as $subscription_group) {
			$groups[] = $subscription_group;
		}

		return $groups;
	}

	/**
	 * Check whether any checkout group requires paid gateway processing.
	 *
	 * @param array<int, array<string, mixed>> $groups Grouped checkout items
	 * @return bool
	 */
	private function has_paid_groups(array $groups): bool
	{
		foreach ($groups as $group) {
			if ($group['type'] !== 'free') {
				return true;
			}
		}

		return false;
	}

	/**
	 * Resolve active financial stacks and validate method intersection and installments across paid groups.
	 *
	 * @param array<int, array<string, mixed>> $groups Grouped checkout items
	 * @param string $payment_method Requested payment method
	 * @param int $installments Requested installment count
	 * @return array<int, array<string, mixed>> Financial stacks indexed by payment_configuration_id
	 * @throws ValidationException
	 */
	private function resolve_and_validate_payment_stacks(array $groups, string $payment_method, int $installments): array
	{
		$stacks = [];
		$intersected_methods = null;
		$has_subscription = false;

		foreach ($groups as $group) {
			if ($group['type'] === 'free') {
				continue;
			}

			if ($group['type'] === 'subscription') {
				$has_subscription = true;
			}

			$config_id = (int) $group['payment_configuration_id'];
			if (!isset($stacks[$config_id])) {
				$stacks[$config_id] = $this->resolve_active_financial_stack($config_id);
			}

			$stack = $stacks[$config_id];
			/** @var PaymentConfiguration $config */
			$config = $stack['config'];
			/** @var PaymentProvider $provider */
			$provider = $stack['provider'];

			foreach ($group['items'] as $item_entry) {
				$product = $item_entry['product'];
				$item_methods = array_values(array_intersect(
					$product->get_payment_methods()->get_methods(),
					$config->get_allowed_methods(),
					$provider->get_supported_methods()
				));

				if (empty($item_methods)) {
					throw new ValidationException("Cart items do not share a compatible payment method");
				}

				$intersected_methods = $intersected_methods === null
					? $item_methods
					: array_values(array_intersect($intersected_methods, $item_methods));

				if (empty($intersected_methods)) {
					throw new ValidationException("Cart items do not share a compatible payment method");
				}
			}
		}

		if ($payment_method === '' || !in_array($payment_method, $intersected_methods ?? [], true)) {
			throw new ValidationException("Payment method is not allowed for this product");
		}

		if ($installments < 1) {
			throw new ValidationException("Invalid installment count for this product");
		}

		if (($has_subscription || $payment_method !== 'credit_card') && $installments > 1) {
			throw new ValidationException("Invalid installment count for this product");
		}

		foreach ($groups as $group) {
			if ($group['type'] !== 'one_time') {
				continue;
			}

			$group_max_installments = null;
			foreach ($group['items'] as $item_entry) {
				$limit = $item_entry['product']->get_max_installments()->get_value();
				$group_max_installments = $group_max_installments === null ? $limit : min($group_max_installments, $limit);
			}

			if ($group_max_installments !== null && $installments > $group_max_installments) {
				throw new ValidationException("Invalid installment count for this product");
			}
		}

		return $stacks;
	}

	/**
	 * Execute Phase 1 inside a single atomic transaction: create orders, order_items, customers, and enrollments.
	 *
	 * @param int $user_id Student user ID
	 * @param Cart $cart Active cart entity
	 * @param array<int, array<string, mixed>> $groups Grouped checkout items
	 * @param array<int, array<string, mixed>> $financial_stacks Resolved financial stacks
	 * @param bool $has_paid_groups Whether paid groups exist
	 * @param string $payment_method Selected payment method
	 * @param int $installments Selected installments
	 * @param CpfCnpj|null $document Validated CPF/CNPJ
	 * @param array<string, string> $billing_details Billing address details
	 * @param string $idempotency_key Request idempotency key
	 * @param string $batch_reference Checkout batch reference
	 * @return array<string, mixed>
	 */
	private function execute_phase_one(
		int $user_id,
		Cart $cart,
		array $groups,
		array $financial_stacks,
		bool $has_paid_groups,
		string $payment_method,
		int $installments,
		?CpfCnpj $document,
		array $billing_details,
		string $idempotency_key,
		string $batch_reference
	): array
	{
		return $this->transaction->run(function () use (
			$user_id,
			$cart,
			$groups,
			$financial_stacks,
			$has_paid_groups,
			$payment_method,
			$installments,
			$document,
			$billing_details,
			$idempotency_key,
			$batch_reference
		): array {
			$customers_by_account = [];
			if ($has_paid_groups && $document !== null) {
				foreach ($financial_stacks as $stack) {
					/** @var PaymentAccount $account */
					$account = $stack['account'];
					$account_id = (int) $account->get_id();
					if (isset($customers_by_account[$account_id])) {
						continue;
					}
					$customers_by_account[$account_id] = $this->upsert_payment_customer(
						$user_id,
						$account_id,
						$document,
						$billing_details
					);
				}
			}

			foreach ($groups as $group_to_validate) {
				foreach ($group_to_validate['items'] as $item_to_validate) {
					$this->run_with_capacity_mapping(function () use ($item_to_validate): void {
						$this->create_enrollment_use_case->validate_and_lock_class(
							(int) $item_to_validate['course']->get_id(),
							$item_to_validate['cart_item']->get_class_id()
						);
					});
				}
			}

			$free_orders = [];
			$free_enrollments = [];
			$paid_groups = [];
			$order_sequence = 0;

			foreach ($groups as $group) {
				$group_idempotency = $order_sequence === 0
					? substr($idempotency_key, 0, 64)
					: substr(hash('sha256', $idempotency_key . ':' . $order_sequence), 0, 64);
				$order_sequence++;

				$group_type = $group['type'];
				$group_items = $group['items'];
				$is_single_item = count($group_items) === 1;
				$first_item = $group_items[0];
				$first_course = $first_item['course'];
				$first_product = $first_item['product'];
				$first_cart_item = $first_item['cart_item'];

				$total_amount_cents = 0;
				$currency = 'BRL';
				$items_snapshot = [];
				$pending_order_items = [];

				foreach ($group_items as $item_entry) {
					$course = $item_entry['course'];
					$product = $item_entry['product'];
					$cart_item = $item_entry['cart_item'];
					$price_version = $this->price_version_repository->find_latest_by_product_id((int) $product->get_id());
					$item_amount = $group_type === 'free' ? 0 : (int) $product->get_price()->get_cents();
					$item_currency = $group_type === 'free' ? 'BRL' : $product->get_price()->get_currency();
					$total_amount_cents += $item_amount;
					$currency = $item_currency;

					$item_snapshot = [
						'course_id' => (int) $course->get_id(),
						'course_title' => $course->get_title(),
						'class_id' => $cart_item->get_class_id(),
						'product_id' => (int) $product->get_id(),
						'product_price_version_id' => $price_version?->get_id(),
						'amount_in_cents' => $item_amount,
						'currency' => $item_currency,
						'billing_model' => $group_type === 'free' ? 'free' : (string) $product->get_billing_model(),
						'cost_center_id' => $product->get_cost_center_id(),
						'is_free' => $group_type === 'free',
					];
					$items_snapshot[] = $item_snapshot;

					$pending_order_items[] = [
						'course_id' => (int) $course->get_id(),
						'class_id' => $cart_item->get_class_id(),
						'product_id' => (int) $product->get_id(),
						'product_price_version_id' => $price_version?->get_id(),
						'cost_center_id' => $product->get_cost_center_id(),
						'amount_in_cents' => $item_amount,
						'currency' => $item_currency,
						'commercial_snapshot' => $item_snapshot,
					];
				}

				$order_snapshot = [
					'is_cart_checkout' => true,
					'checkout_batch_reference' => $batch_reference,
					'billing_model' => $group_type,
					'amount_in_cents' => $total_amount_cents,
					'currency' => $currency,
					'items' => $items_snapshot,
				];
				if ($is_single_item) {
					$order_snapshot['course_title'] = $first_course->get_title();
					if ($group_type === 'free') {
						$order_snapshot['is_free'] = true;
					} else {
						$order_snapshot['installments'] = $installments;
						$order_snapshot['subscription_interval'] = $first_product->get_subscription_interval()?->get_value();
					}
				}

				if ($group_type === 'free') {
					$first_price_version = $is_single_item ? ($pending_order_items[0]['product_price_version_id']) : null;
					$order = Order::create(
						$this->generate_reference_id('ORD'),
						$group_idempotency,
						$user_id,
						$is_single_item ? (int) $first_course->get_id() : null,
						$is_single_item ? (int) $first_product->get_id() : null,
						'free',
						'free',
						0,
						'BRL',
						OrderStatus::paid(),
						1,
						$is_single_item ? $first_cart_item->get_class_id() : null,
						$first_price_version,
						null,
						null,
						$is_single_item ? $first_product->get_cost_center_id() : null,
						null,
						null,
						null,
						$order_snapshot,
						null,
						new DateTime(),
						null,
						null,
						null,
						null,
						null,
						$cart->get_id(),
						$batch_reference
					);

					$saved_order = $this->order_repository->save($order);
					$saved_items = $this->persist_order_items((int) $saved_order->get_id(), $pending_order_items);
					$saved_order->attach_items($saved_items);

					foreach ($group_items as $item_entry) {
						$enrollment_result = $this->create_enrollment_with_capacity_mapping(
							$user_id,
							(int) $item_entry['course']->get_id(),
							EnrollmentOrigin::free(),
							$item_entry['cart_item']->get_class_id(),
							$saved_order->get_id(),
							true
						);
						$free_enrollments[] = $enrollment_result['enrollment'];
						$cart->remove_item((int) $item_entry['course']->get_id());
					}

					$free_orders[] = $saved_order;
					continue;
				}

				$config_id = (int) $group['payment_configuration_id'];
				$stack = $financial_stacks[$config_id];
				/** @var PaymentConfiguration $config */
				$config = $stack['config'];
				/** @var PaymentAccount $account */
				$account = $stack['account'];
				/** @var PaymentProvider $provider */
				$provider = $stack['provider'];
				$customer = $customers_by_account[(int) $account->get_id()];

				$order_snapshot['payment_configuration_id'] = $config->get_id();
				$order_snapshot['installments'] = $group_type === 'subscription' ? 1 : $installments;

				$first_price_version = $is_single_item ? ($pending_order_items[0]['product_price_version_id']) : null;
				$order = Order::create(
					$this->generate_reference_id('ORD'),
					$group_idempotency,
					$user_id,
					$is_single_item ? (int) $first_course->get_id() : null,
					$is_single_item ? (int) $first_product->get_id() : null,
					$group_type,
					$payment_method,
					$total_amount_cents,
					$currency,
					OrderStatus::pending(),
					$group_type === 'subscription' ? 1 : $installments,
					$is_single_item ? $first_cart_item->get_class_id() : null,
					$first_price_version,
					$config->get_id(),
					$account->get_id(),
					$is_single_item ? $first_product->get_cost_center_id() : null,
					$customer->get_id(),
					null,
					$provider->get_slug(),
					$order_snapshot,
					null,
					null,
					null,
					null,
					null,
					null,
					null,
					$cart->get_id(),
					$batch_reference
				);

				$saved_order = $this->order_repository->save($order);
				$saved_items = $this->persist_order_items((int) $saved_order->get_id(), $pending_order_items);
				$saved_order->attach_items($saved_items);

				$group_enrollments = [];
				$origin = $group_type === 'subscription' ? EnrollmentOrigin::subscription() : EnrollmentOrigin::one_time();
				foreach ($group_items as $item_entry) {
					$enrollment_result = $this->create_enrollment_with_capacity_mapping(
						$user_id,
						(int) $item_entry['course']->get_id(),
						$origin,
						$item_entry['cart_item']->get_class_id(),
						$saved_order->get_id(),
						false
					);
					$group_enrollments[] = $enrollment_result['enrollment'];
				}

				$paid_groups[] = [
					'type' => $group_type,
					'order' => $saved_order,
					'order_items' => $saved_items,
					'items' => $group_items,
					'enrollments' => $group_enrollments,
					'financial_stack' => $stack,
				];
			}

			if (empty($paid_groups)) {
				$cart->mark_converted();
				$cart = $this->cart_repository->save($cart);
			} elseif (!empty($free_orders)) {
				$cart = $this->cart_repository->save($cart);
			}

			return [
				'cart' => $cart,
				'free_orders' => $free_orders,
				'free_enrollments' => $free_enrollments,
				'paid_groups' => $paid_groups,
				'customers_by_account' => $customers_by_account,
			];
		});
	}

	/**
	 * Finalize a single paid group after gateway approval inside an atomic DB transaction.
	 *
	 * @param array<string, mixed> $prepared_group Prepared group data
	 * @param PaymentCustomer $customer Payment customer entity
	 * @param array<string, mixed> $gateway_result Normalized gateway response
	 * @param Cart $cart Active cart entity
	 * @return array{order: Order, enrollments: array<Enrollment>, cart: Cart, customer: PaymentCustomer}
	 */
	private function finalize_paid_group(
		array $prepared_group,
		PaymentCustomer $customer,
		array $gateway_result,
		Cart $cart
	): array
	{
		return $this->transaction->run(function () use ($prepared_group, $customer, $gateway_result, $cart): array {
			/** @var Order $order */
			$order = $prepared_group['order'];
			/** @var array<Enrollment> $enrollments */
			$enrollments = $prepared_group['enrollments'];
			/** @var array<string, mixed> $stack */
			$stack = $prepared_group['financial_stack'];
			/** @var PaymentAccount $account */
			$account = $stack['account'];
			/** @var PaymentProvider $provider */
			$provider = $stack['provider'];
			$billing_model = $prepared_group['type'];

			if (!empty($gateway_result['provider_customer_id'])) {
				$customer->attach_provider_customer_id((string) $gateway_result['provider_customer_id']);
				$customer = $this->payment_customer_repository->save($customer);
			}

			$subscription_id = null;
			$cycle_map = [];
			$active_cycle_ends_at = null;

			if ($billing_model === 'subscription') {
				$subscription = Subscription::create(
					(int) $order->get_id(),
					$this->generate_reference_id('SUB'),
					$order->get_user_id(),
					(int) $order->get_course_id(),
					(int) $order->get_product_id(),
					(int) $order->get_payment_configuration_id(),
					(int) $account->get_id(),
					(int) $customer->get_id(),
					(string) ($order->get_commercial_snapshot()['subscription_interval'] ?? 'monthly'),
					$order->get_payment_method(),
					$order->get_amount_in_cents(),
					$order->get_currency(),
					new SubscriptionStatus((string) $gateway_result['status']),
					$order->get_class_id(),
					$order->get_cost_center_id(),
					(string) $gateway_result['provider_subscription_id'],
					null,
					!empty($gateway_result['next_due_date']) ? new DateTime((string) $gateway_result['next_due_date']) : null,
					!empty($gateway_result['end_date']) ? new DateTime((string) $gateway_result['end_date']) : null
				);

				$saved_subscription = $this->subscription_repository->save($subscription);
				$subscription_id = (int) $saved_subscription->get_id();
				$order->attach_provider_order((string) $gateway_result['provider_subscription_id'], $provider->get_slug());

				foreach ($enrollments as $enrollment_index => $enrollment) {
					$enrollment->attach_subscription($subscription_id);
					$enrollments[$enrollment_index] = $this->enrollment_repository->save($enrollment);
				}

				foreach ($gateway_result['cycles'] ?? [] as $cycle_data) {
					$cycle_entity = SubscriptionCycle::create(
						$subscription_id,
						(string) $cycle_data['provider_cycle_id'],
						(int) $cycle_data['sequence'],
						new DateTime((string) $cycle_data['starts_at']),
						new DateTime((string) $cycle_data['ends_at']),
						new CycleStatus((string) $cycle_data['status']),
						(int) $cycle_data['amount_in_cents'],
						(string) ($cycle_data['currency'] ?? 'BRL')
					);
					$saved_cycle = $this->cycle_repository->save($cycle_entity);
					$cycle_map[$saved_cycle->get_provider_cycle_id()] = $saved_cycle->get_id();
					if ($active_cycle_ends_at === null) {
						$active_cycle_ends_at = $saved_cycle->get_ends_at();
					}
				}
			} else {
				$order->attach_provider_order((string) $gateway_result['provider_order_id'], $provider->get_slug());
			}

			$any_charge_paid = false;
			$all_charges_paid = !empty($gateway_result['charges']);

			foreach ($gateway_result['charges'] ?? [] as $charge_data) {
				$cycle_id = !empty($charge_data['provider_cycle_id']) && isset($cycle_map[$charge_data['provider_cycle_id']])
					? $cycle_map[$charge_data['provider_cycle_id']]
					: null;

				$charge = Charge::create(
					(int) $account->get_id(),
					(string) $charge_data['provider_charge_id'],
					(string) $charge_data['payment_method'],
					new ChargeStatus((string) $charge_data['status']),
					(int) $charge_data['amount_in_cents'],
					(string) ($charge_data['currency'] ?? 'BRL'),
					(int) $order->get_id(),
					$subscription_id,
					$cycle_id,
					$charge_data['provider_order_id'] ?? null,
					$charge_data['provider_subscription_id'] ?? null,
					$charge_data['provider_cycle_id'] ?? null,
					$charge_data['reference_id'] ?? $order->get_reference_id(),
					$charge_data['paid_amount_in_cents'] ?? null,
					$charge_data['refunded_amount_in_cents'] ?? null,
					$charge_data['installment_number'] ?? null,
					!empty($charge_data['due_date']) ? new DateTime((string) $charge_data['due_date']) : null,
					!empty($charge_data['paid_at']) ? new DateTime((string) $charge_data['paid_at']) : null,
					!empty($charge_data['refunded_at']) ? new DateTime((string) $charge_data['refunded_at']) : null,
					$charge_data['pix_copy_paste'] ?? null,
					$charge_data['pix_qr_code_base64'] ?? null,
					!empty($charge_data['pix_expires_at']) ? new DateTime((string) $charge_data['pix_expires_at']) : null,
					$charge_data['boleto_digitable_line'] ?? null,
					$charge_data['boleto_barcode'] ?? null,
					$charge_data['boleto_pdf_url'] ?? null,
					$charge_data['boleto_our_number'] ?? null,
					$charge_data['card_brand'] ?? null,
					$charge_data['card_last_four'] ?? null,
					$charge_data['card_token'] ?? null,
					$charge_data['payment_url'] ?? null,
					$charge_data['receipt_url'] ?? null
				);

				$this->charge_repository->save($charge);

				if ($charge->get_status()->is_paid()) {
					$any_charge_paid = true;
				} else {
					$all_charges_paid = false;
				}
			}

			if ($all_charges_paid && $any_charge_paid) {
				$order->mark_paid();
			} elseif ($any_charge_paid) {
				$order->mark_partially_paid();
			}

			$saved_order = $this->order_repository->save($order);
			$saved_order->attach_items($prepared_group['order_items']);

			if ($any_charge_paid) {
				foreach ($enrollments as $enrollment_index => $enrollment) {
					$enrollments[$enrollment_index] = $this->activate_enrollment_use_case->execute(
						(int) $enrollment->get_id(),
						$billing_model === 'subscription' ? $active_cycle_ends_at : null
					);
				}
			}

			foreach ($prepared_group['items'] as $item_entry) {
				$course_id = (int) $item_entry['course']->get_id();
				if ($cart->has_item($course_id)) {
					$cart->remove_item($course_id);
				}
			}

			if ($cart->is_empty()) {
				$cart->mark_converted();
			}

			$saved_cart = $this->cart_repository->save($cart);

			return [
				'order' => $saved_order,
				'enrollments' => $enrollments,
				'cart' => $saved_cart,
				'customer' => $customer,
			];
		});
	}

	/**
	 * Mark failed order and cancel unsubmitted downstream groups when a gateway error occurs in Phase 2.
	 *
	 * @param array<int, array<string, mixed>> $paid_groups All prepared paid groups
	 * @param int $failed_index Index of the group whose gateway call failed
	 * @param string $failure_reason Error message
	 * @return void
	 */
	private function compensate_failed_groups(array $paid_groups, int $failed_index, string $failure_reason): void
	{
		$this->transaction->run(function () use ($paid_groups, $failed_index, $failure_reason): void {
			foreach ($paid_groups as $group_index => $prepared_group) {
				if ($group_index < $failed_index) {
					continue;
				}

				/** @var Order $order */
				$order = $prepared_group['order'];
				if ($group_index === $failed_index) {
					$order->mark_failed($failure_reason);
				} else {
					$order->mark_canceled();
				}
				$this->order_repository->save($order);

				foreach ($prepared_group['enrollments'] as $enrollment) {
					$this->update_enrollment_status_use_case->execute((int) $enrollment->get_id(), 'cancel');
				}
			}
		});
	}

	/**
	 * Create enrollment with snapshot and map class capacity conflict into ValidationException.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param EnrollmentOrigin $origin Enrollment origin
	 * @param int|null $class_id Selected class ID
	 * @param int|null $order_id Order ID
	 * @param bool $activate_immediately Whether to activate immediately
	 * @return array{enrollment: Enrollment, snapshot: \app\domain\enrollment\EnrollmentCurriculumSnapshot}
	 * @throws ValidationException
	 */
	private function create_enrollment_with_capacity_mapping(
		int $user_id,
		int $course_id,
		EnrollmentOrigin $origin,
		?int $class_id,
		?int $order_id,
		bool $activate_immediately
	): array
	{
		return $this->run_with_capacity_mapping(function () use (
			$user_id,
			$course_id,
			$origin,
			$class_id,
			$order_id,
			$activate_immediately
		): array {
			return $this->create_enrollment_use_case->execute(
				$user_id,
				$course_id,
				$origin,
				$class_id,
				$order_id,
				null,
				$activate_immediately
			);
		});
	}

	/**
	 * Execute a class validation or enrollment operation mapping capacity conflicts to validation errors.
	 *
	 * @param callable $callback Operation callback
	 * @return mixed
	 * @throws ValidationException When class seat capacity is exhausted
	 * @throws ConflictException For other conflicts
	 */
	private function run_with_capacity_mapping(callable $callback)
	{
		try {
			return $callback();
		} catch (ConflictException $conflict_exception) {
			if ($conflict_exception->getMessage() === 'Selected class has reached maximum student capacity') {
				throw new ValidationException(
					'Selected class has reached maximum student capacity',
					[],
					$conflict_exception
				);
			}
			throw $conflict_exception;
		}
	}

	/**
	 * Persist OrderItem entities for a saved Order.
	 *
	 * @param int $order_id Order ID
	 * @param array<int, array<string, mixed>> $pending_items Pending item payloads
	 * @return array<OrderItem>
	 */
	private function persist_order_items(int $order_id, array $pending_items): array
	{
		$entities = [];
		foreach ($pending_items as $item_data) {
			$entities[] = OrderItem::create(
				$order_id,
				$item_data['course_id'],
				$item_data['product_id'],
				$item_data['amount_in_cents'],
				$item_data['currency'],
				$item_data['class_id'],
				$item_data['product_price_version_id'],
				$item_data['cost_center_id'],
				$item_data['commercial_snapshot']
			);
		}

		return $this->order_item_repository->save_batch($order_id, $entities);
	}

	/**
	 * Upsert a PaymentCustomer record for a payment account.
	 *
	 * @param int $user_id User ID
	 * @param int $account_id Payment account ID
	 * @param CpfCnpj $document Validated CPF/CNPJ
	 * @param array<string, string> $billing_details Billing details
	 * @return PaymentCustomer
	 */
	private function upsert_payment_customer(
		int $user_id,
		int $account_id,
		CpfCnpj $document,
		array $billing_details
	): PaymentCustomer
	{
		$customer = $this->payment_customer_repository->find_by_user_and_account($user_id, $account_id);
		if ($customer === null) {
			$customer = PaymentCustomer::create(
				$user_id,
				$account_id,
				$document,
				null,
				$billing_details['mobile_phone'],
				$billing_details['postal_code'],
				$billing_details['street'],
				$billing_details['address_number'],
				$billing_details['address_complement'],
				$billing_details['neighborhood']
			);
		} else {
			$customer->update_billing_details(
				$document,
				$billing_details['mobile_phone'] !== '' ? $billing_details['mobile_phone'] : $customer->get_mobile_phone(),
				$billing_details['postal_code'] !== '' ? $billing_details['postal_code'] : $customer->get_postal_code(),
				$billing_details['street'] !== '' ? $billing_details['street'] : $customer->get_street(),
				$billing_details['address_number'] !== '' ? $billing_details['address_number'] : $customer->get_address_number(),
				$billing_details['address_complement'] !== '' ? $billing_details['address_complement'] : $customer->get_address_complement(),
				$billing_details['neighborhood'] !== '' ? $billing_details['neighborhood'] : $customer->get_neighborhood()
			);
		}

		return $this->payment_customer_repository->save($customer);
	}

	/**
	 * Build normalized gateway request payload for a prepared paid group.
	 *
	 * @param int $user_id Student user ID
	 * @param string $user_name Student name
	 * @param string $user_email Student email
	 * @param array<string, mixed> $prepared_group Prepared group data
	 * @param PaymentCustomer $customer PaymentCustomer entity
	 * @param string $payment_method Payment method
	 * @param int $installments Installments count
	 * @param array<string, mixed> $input Raw checkout input
	 * @return array<string, mixed>
	 */
	private function build_gateway_payload(
		int $user_id,
		string $user_name,
		string $user_email,
		array $prepared_group,
		PaymentCustomer $customer,
		string $payment_method,
		int $installments,
		array $input
	): array
	{
		/** @var Order $order */
		$order = $prepared_group['order'];
		$titles = [];
		$sdk_items = [];

		foreach ($prepared_group['items'] as $item_entry) {
			$course = $item_entry['course'];
			$product = $item_entry['product'];
			$titles[] = $course->get_title();
			$sdk_items[] = [
				'description' => $course->get_title(),
				'quantity' => 1,
				'amount_in_cents' => (int) $product->get_price()->get_cents(),
			];
		}

		$description = count($titles) === 1
			? $titles[0]
			: mb_substr('Pedido ' . $order->get_reference_id() . ': ' . implode(', ', $titles), 0, 250);

		$gateway_payload = [
			'reference_id' => $order->get_reference_id(),
			'description' => $description,
			'amount_in_cents' => $order->get_amount_in_cents(),
			'payment_method' => $payment_method,
			'installments' => $prepared_group['type'] === 'subscription' ? 1 : $installments,
			'remote_ip' => (string) ($input['remote_ip'] ?? ''),
			'items' => $sdk_items,
			'customer' => [
				'name' => $user_name,
				'email' => $user_email,
				'document' => (string) $customer->get_document_number(),
				'mobile_phone' => $customer->get_mobile_phone(),
				'postal_code' => $customer->get_postal_code(),
				'street' => $customer->get_street(),
				'address_number' => $customer->get_address_number(),
				'address_complement' => $customer->get_address_complement(),
				'neighborhood' => $customer->get_neighborhood(),
				'reference_id' => 'usr_' . $user_id,
				'provider_customer_id' => $customer->get_provider_customer_id(),
			],
		];

		if ($payment_method === 'credit_card') {
			$gateway_payload['card'] = [
				'holder_name' => trim((string) $input['card_holder_name']),
				'number' => preg_replace('/\D+/', '', (string) $input['card_number']) ?? '',
				'expiry_month' => trim((string) $input['card_expiry_month']),
				'expiry_year' => trim((string) $input['card_expiry_year']),
				'cvv' => trim((string) $input['card_cvv']),
			];
		}

		return $gateway_payload;
	}

	/**
	 * Build idempotent checkout result from previously persisted batch orders.
	 *
	 * @param array<Order> $orders Existing orders
	 * @param string $batch_reference Batch reference
	 * @return array{checkout_batch_reference: string, orders: array<Order>, order: ?Order, enrollments: array<Enrollment>}
	 */
	private function build_result_from_orders(array $orders, string $batch_reference): array
	{
		$enrollments = [];
		foreach ($orders as $order) {
			foreach ($this->enrollment_repository->find_all_by_order_id((int) $order->get_id()) as $enrollment) {
				$enrollments[] = $enrollment;
			}
		}

		return [
			'checkout_batch_reference' => $batch_reference,
			'orders' => $orders,
			'order' => $orders[0] ?? null,
			'enrollments' => $enrollments,
		];
	}

	/**
	 * Resolve and validate active PaymentConfiguration, PaymentAccount, PaymentCredential, and PaymentProvider.
	 *
	 * @param int $config_id Payment configuration ID
	 * @return array<string, mixed>
	 * @throws ValidationException
	 */
	private function resolve_active_financial_stack(int $config_id): array
	{
		if ($config_id <= 0) {
			throw new ValidationException("Course is not available for sale");
		}

		$config = $this->payment_configuration_repository->find_by_id($config_id);
		if ($config === null || !$config->is_active()) {
			throw new ValidationException("Payment configuration not found or inactive");
		}

		$account = $this->payment_account_repository->find_by_id($config->get_payment_account_id());
		if ($account === null || $account->get_status() !== PaymentAccount::STATUS_ACTIVE) {
			throw new ValidationException("Payment configuration not found or inactive");
		}

		$credential = $this->payment_credential_repository->find_by_id($account->get_credential_id());
		if ($credential === null || !$credential->is_active()) {
			throw new ValidationException("Payment configuration not found or inactive");
		}

		$provider = $this->payment_provider_repository->find_by_id($account->get_provider_id());
		if ($provider === null || !$provider->is_active()) {
			throw new ValidationException("Payment provider not found");
		}

		return [
			'config' => $config,
			'account' => $account,
			'credential' => $credential,
			'provider' => $provider,
		];
	}

	/**
	 * Validate credit card and cardholder fields.
	 *
	 * @param array<string, mixed> $input Raw checkout input
	 * @param string $mobile_phone Phone
	 * @param string $postal_code Postal code
	 * @param string $address_number Address number
	 * @return void
	 * @throws ValidationException
	 */
	private function validate_credit_card_input(array $input, string $mobile_phone, string $postal_code, string $address_number): void
	{
		if ($mobile_phone === '' || $postal_code === '' || $address_number === '') {
			throw new ValidationException("Cardholder billing details are required for credit card payment");
		}

		$required_card = ['card_holder_name', 'card_number', 'card_expiry_month', 'card_expiry_year', 'card_cvv'];
		foreach ($required_card as $field) {
			if (trim((string) ($input[$field] ?? '')) === '') {
				throw new ValidationException("Cardholder billing details are required for credit card payment");
			}
		}
	}

	/**
	 * Derive a deterministic checkout batch reference per user and idempotency key.
	 *
	 * @param int $user_id Student user ID
	 * @param string $idempotency_key Idempotency key
	 * @return string
	 */
	private function derive_batch_reference(int $user_id, string $idempotency_key): string
	{
		return 'CHK-' . strtoupper(substr(hash('sha256', $user_id . ':' . $idempotency_key), 0, 24));
	}

	/**
	 * Generate a unique reference string.
	 *
	 * @param string $prefix Reference prefix
	 * @return string
	 */
	private function generate_reference_id(string $prefix): string
	{
		return $prefix . '-' . strtoupper(bin2hex(random_bytes(8)));
	}

	/**
	 * Generate a UUID v4 fallback key.
	 *
	 * @return string
	 */
	private function generate_uuid_v4(): string
	{
		$bytes = random_bytes(16);
		$bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
		$bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);

		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
	}
}
