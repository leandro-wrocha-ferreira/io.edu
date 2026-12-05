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
use app\domain\sales\Charge;
use app\domain\sales\Order;
use app\domain\sales\PaymentCustomer;
use app\domain\sales\ports\PaymentGatewayPortInterface;
use app\domain\sales\repositories\ChargeRepositoryInterface;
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
 * Use case orchestrating student course checkout (free, one-time, and subscription) in 3 safe phases.
 */
class CheckoutCourseUseCase
{
	private TransactionInterface $transaction;
	private CourseRepositoryInterface $course_repository;
	private ProductRepositoryInterface $product_repository;
	private ProductPriceVersionRepositoryInterface $price_version_repository;
	private PaymentConfigurationRepositoryInterface $payment_configuration_repository;
	private PaymentAccountRepositoryInterface $payment_account_repository;
	private PaymentCredentialRepositoryInterface $payment_credential_repository;
	private PaymentProviderRepositoryInterface $payment_provider_repository;
	private PaymentCustomerRepositoryInterface $payment_customer_repository;
	private OrderRepositoryInterface $order_repository;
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
	 * @param CourseRepositoryInterface $course_repository
	 * @param ProductRepositoryInterface $product_repository
	 * @param ProductPriceVersionRepositoryInterface $price_version_repository
	 * @param PaymentConfigurationRepositoryInterface $payment_configuration_repository
	 * @param PaymentAccountRepositoryInterface $payment_account_repository
	 * @param PaymentCredentialRepositoryInterface $payment_credential_repository
	 * @param PaymentProviderRepositoryInterface $payment_provider_repository
	 * @param PaymentCustomerRepositoryInterface $payment_customer_repository
	 * @param OrderRepositoryInterface $order_repository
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
		CourseRepositoryInterface $course_repository,
		ProductRepositoryInterface $product_repository,
		ProductPriceVersionRepositoryInterface $price_version_repository,
		PaymentConfigurationRepositoryInterface $payment_configuration_repository,
		PaymentAccountRepositoryInterface $payment_account_repository,
		PaymentCredentialRepositoryInterface $payment_credential_repository,
		PaymentProviderRepositoryInterface $payment_provider_repository,
		PaymentCustomerRepositoryInterface $payment_customer_repository,
		OrderRepositoryInterface $order_repository,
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
		$this->course_repository = $course_repository;
		$this->product_repository = $product_repository;
		$this->price_version_repository = $price_version_repository;
		$this->payment_configuration_repository = $payment_configuration_repository;
		$this->payment_account_repository = $payment_account_repository;
		$this->payment_credential_repository = $payment_credential_repository;
		$this->payment_provider_repository = $payment_provider_repository;
		$this->payment_customer_repository = $payment_customer_repository;
		$this->order_repository = $order_repository;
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
	 * Execute the student checkout flow.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param array<string, mixed> $input Checkout submission payload
	 * @return array{order: Order, enrollment: Enrollment}
	 * @throws NotFoundException
	 * @throws ValidationException
	 * @throws ConflictException
	 */
	public function execute(int $user_id, int $course_id, array $input): array
	{
		$idempotency_key = trim((string) ($input['idempotency_key'] ?? ''));
		if ($idempotency_key === '') {
			$idempotency_key = $this->generate_uuid_v4();
		}

		$existing_order = $this->order_repository->find_by_idempotency_key($idempotency_key);
		if ($existing_order !== null) {
			return [
				'order' => $existing_order,
				'enrollment' => $this->enrollment_repository->find_by_order_id((int) $existing_order->get_id()),
			];
		}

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

		$class_id = isset($input['class_id']) && (int) $input['class_id'] > 0 ? (int) $input['class_id'] : null;

		if ($product->is_free()) {
			return $this->process_free_checkout($user_id, $course_id, $class_id, $product->get_id(), $idempotency_key, $course->get_title());
		}

		return $this->process_paid_checkout($user_id, $user->get_name(), (string) $user->get_email(), $course_id, $course->get_title(), $class_id, $product, $idempotency_key, $input);
	}

	/**
	 * Process immediate free course enrollment inside a single transaction.
	 *
	 * @param int $user_id User ID
	 * @param int $course_id Course ID
	 * @param int|null $class_id Class ID
	 * @param int|null $product_id Product ID
	 * @param string $idempotency_key Idempotency key
	 * @param string $course_title Course title
	 * @return array{order: Order, enrollment: Enrollment}
	 */
	private function process_free_checkout(
		int $user_id,
		int $course_id,
		?int $class_id,
		?int $product_id,
		string $idempotency_key,
		string $course_title
	): array
	{
		return $this->transaction->run(function () use ($user_id, $course_id, $class_id, $product_id, $idempotency_key, $course_title): array {
			$price_version = $this->price_version_repository->find_latest_by_product_id((int) $product_id);
			$order = Order::create(
				$this->generate_reference_id('ORD'),
				$idempotency_key,
				$user_id,
				$course_id,
				(int) $product_id,
				'free',
				'free',
				0,
				'BRL',
				OrderStatus::paid(),
				1,
				$class_id,
				$price_version?->get_id(),
				null,
				null,
				null,
				null,
				null,
				null,
				[
					'course_title' => $course_title,
					'is_free' => true,
					'amount_in_cents' => 0,
				],
				null,
				new DateTime()
			);

			$saved_order = $this->order_repository->save($order);
			$enrollment_result = $this->create_enrollment_use_case->execute(
				$user_id,
				$course_id,
				EnrollmentOrigin::free(),
				$class_id,
				$saved_order->get_id(),
				null,
				true
			);

			return [
				'order' => $saved_order,
				'enrollment' => $enrollment_result['enrollment'],
			];
		});
	}

	/**
	 * Process paid checkout in 3 phases (DB prepare -> Gateway HTTP -> DB finalize).
	 *
	 * @param int $user_id Student user ID
	 * @param string $user_name Student name
	 * @param string $user_email Student email
	 * @param int $course_id Course ID
	 * @param string $course_title Course title
	 * @param int|null $class_id Selected class ID
	 * @param \app\domain\commercial\Product $product Commercial product
	 * @param string $idempotency_key Idempotency key
	 * @param array<string, mixed> $input Checkout form payload
	 * @return array{order: Order, enrollment: Enrollment}
	 */
	private function process_paid_checkout(
		int $user_id,
		string $user_name,
		string $user_email,
		int $course_id,
		string $course_title,
		?int $class_id,
		$product,
		string $idempotency_key,
		array $input
	): array
	{
		$payment_method = strtolower(trim((string) ($input['payment_method'] ?? '')));
		$installments = (int) ($input['installments'] ?? 1);
		$billing_model = (string) $product->get_billing_model();

		$financial_stack = $this->resolve_active_financial_stack((int) $product->get_payment_configuration_id(), $payment_method, $product);
		$this->validate_installments($billing_model, $payment_method, $installments, $product->get_max_installments()->get_value());

		$document = new CpfCnpj((string) ($input['document'] ?? ''));
		$mobile_phone = trim((string) ($input['mobile_phone'] ?? ''));
		$postal_code = trim((string) ($input['postal_code'] ?? ''));
		$street = trim((string) ($input['street'] ?? ''));
		$address_number = trim((string) ($input['address_number'] ?? ''));
		$address_complement = trim((string) ($input['address_complement'] ?? ''));
		$neighborhood = trim((string) ($input['neighborhood'] ?? ''));

		if ($payment_method === 'credit_card') {
			$this->validate_credit_card_input($input, $mobile_phone, $postal_code, $address_number);
		}

		// Phase 1: Local DB transaction (lock class, create pending Order + Enrollment with curriculum snapshot)
		$prepared = $this->transaction->run(function () use (
			$user_id,
			$course_id,
			$course_title,
			$class_id,
			$product,
			$financial_stack,
			$payment_method,
			$installments,
			$billing_model,
			$idempotency_key,
			$document,
			$mobile_phone,
			$postal_code,
			$street,
			$address_number,
			$address_complement,
			$neighborhood
		): array {
			/** @var PaymentAccount $account */
			$account = $financial_stack['account'];
			/** @var PaymentConfiguration $config */
			$config = $financial_stack['config'];
			/** @var PaymentProvider $provider */
			$provider = $financial_stack['provider'];

			$customer = $this->payment_customer_repository->find_by_user_and_account($user_id, (int) $account->get_id());
			if ($customer === null) {
				$customer = PaymentCustomer::create(
					$user_id,
					(int) $account->get_id(),
					$document,
					null,
					$mobile_phone,
					$postal_code,
					$street,
					$address_number,
					$address_complement,
					$neighborhood
				);
			} else {
				$customer->update_billing_details(
					$document,
					$mobile_phone !== '' ? $mobile_phone : $customer->get_mobile_phone(),
					$postal_code !== '' ? $postal_code : $customer->get_postal_code(),
					$street !== '' ? $street : $customer->get_street(),
					$address_number !== '' ? $address_number : $customer->get_address_number(),
					$address_complement !== '' ? $address_complement : $customer->get_address_complement(),
					$neighborhood !== '' ? $neighborhood : $customer->get_neighborhood()
				);
			}
			$saved_customer = $this->payment_customer_repository->save($customer);

			$amount_in_cents = (int) $product->get_price()->get_cents();
			$currency = $product->get_price()->get_currency();
			$price_version = $this->price_version_repository->find_latest_by_product_id((int) $product->get_id());

			$order = Order::create(
				$this->generate_reference_id('ORD'),
				$idempotency_key,
				$user_id,
				$course_id,
				(int) $product->get_id(),
				$billing_model,
				$payment_method,
				$amount_in_cents,
				$currency,
				OrderStatus::pending(),
				$installments,
				$class_id,
				$price_version?->get_id(),
				$config->get_id(),
				$account->get_id(),
				$product->get_cost_center_id(),
				$saved_customer->get_id(),
				null,
				$provider->get_slug(),
				[
					'course_title' => $course_title,
					'amount_in_cents' => $amount_in_cents,
					'currency' => $currency,
					'billing_model' => $billing_model,
					'installments' => $installments,
					'subscription_interval' => $product->get_subscription_interval()?->get_value(),
					'cost_center_id' => $product->get_cost_center_id(),
					'payment_configuration_id' => $config->get_id(),
				]
			);

			$saved_order = $this->order_repository->save($order);
			$origin = $billing_model === 'subscription' ? EnrollmentOrigin::subscription() : EnrollmentOrigin::one_time();
			$enrollment_result = $this->create_enrollment_use_case->execute(
				$user_id,
				$course_id,
				$origin,
				$class_id,
				$saved_order->get_id(),
				null,
				false
			);

			return [
				'order' => $saved_order,
				'enrollment' => $enrollment_result['enrollment'],
				'customer' => $saved_customer,
			];
		});

		/** @var Order $order */
		$order = $prepared['order'];
		/** @var Enrollment $enrollment */
		$enrollment = $prepared['enrollment'];
		/** @var PaymentCustomer $customer */
		$customer = $prepared['customer'];

		// Phase 2: External HTTP call via providers-sdk (NO DB lock held)
		$gateway_payload = [
			'reference_id' => $order->get_reference_id(),
			'description' => $course_title,
			'amount_in_cents' => $order->get_amount_in_cents(),
			'payment_method' => $payment_method,
			'installments' => $installments,
			'remote_ip' => (string) ($input['remote_ip'] ?? ''),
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

		try {
			if ($billing_model === 'subscription') {
				$gateway_payload['interval'] = (string) $product->get_subscription_interval();
				$gateway_payload['max_cycles'] = $product->get_max_billing_cycles();
				$gateway_result = $this->gateway_port->create_subscription(
					$financial_stack['provider'],
					$financial_stack['account'],
					$financial_stack['credential'],
					$gateway_payload
				);
			} else {
				$gateway_result = $this->gateway_port->create_one_off_order(
					$financial_stack['provider'],
					$financial_stack['account'],
					$financial_stack['credential'],
					$gateway_payload
				);
			}
		} catch (\Throwable $throwable) {
			$this->transaction->run(function () use ($order, $enrollment, $throwable): void {
				$order->mark_failed($throwable->getMessage());
				$this->order_repository->save($order);
				$this->update_enrollment_status_use_case->execute((int) $enrollment->get_id(), 'cancel');
			});

			throw $throwable;
		}

		// Phase 3: Persist gateway response, charges, subscription/cycles, and activate enrollment if paid
		return $this->transaction->run(function () use ($order, $enrollment, $customer, $financial_stack, $billing_model, $gateway_result): array {
			/** @var PaymentAccount $account */
			$account = $financial_stack['account'];
			/** @var PaymentProvider $provider */
			$provider = $financial_stack['provider'];

			if (!empty($gateway_result['provider_customer_id'])) {
				$customer->attach_provider_customer_id((string) $gateway_result['provider_customer_id']);
				$this->payment_customer_repository->save($customer);
			}

			$subscription_id = null;
			$cycle_map = [];
			$active_cycle_ends_at = null;

			if ($billing_model === 'subscription') {
				$subscription = Subscription::create(
					(int) $order->get_id(),
					$this->generate_reference_id('SUB'),
					$order->get_user_id(),
					$order->get_course_id(),
					$order->get_product_id(),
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

				$enrollment->attach_subscription($subscription_id);
				$enrollment = $this->enrollment_repository->save($enrollment);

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

			if ($any_charge_paid) {
				$enrollment = $this->activate_enrollment_use_case->execute(
					(int) $enrollment->get_id(),
					$billing_model === 'subscription' ? $active_cycle_ends_at : null
				);
			}

			return [
				'order' => $saved_order,
				'enrollment' => $enrollment,
			];
		});
	}

	/**
	 * Resolve and validate active PaymentConfiguration, PaymentAccount, PaymentCredential, and PaymentProvider.
	 *
	 * @param int $config_id Payment configuration ID
	 * @param string $payment_method Requested payment method
	 * @param \app\domain\commercial\Product $product Commercial product
	 * @return array<string, mixed>
	 */
	private function resolve_active_financial_stack(int $config_id, string $payment_method, $product): array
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

		$allowed_methods = array_values(array_intersect(
			$product->get_payment_methods()->get_methods(),
			$config->get_allowed_methods(),
			$provider->get_supported_methods()
		));

		if (!in_array($payment_method, $allowed_methods, true)) {
			throw new ValidationException("Payment method is not allowed for this product");
		}

		return [
			'config' => $config,
			'account' => $account,
			'credential' => $credential,
			'provider' => $provider,
		];
	}

	/**
	 * Validate requested installment count against billing model and product limit.
	 *
	 * @param string $billing_model Billing model
	 * @param string $payment_method Payment method
	 * @param int $installments Requested installments
	 * @param int $max_installments Product limit
	 * @return void
	 */
	private function validate_installments(string $billing_model, string $payment_method, int $installments, int $max_installments): void
	{
		if ($installments < 1) {
			throw new ValidationException("Invalid installment count for this product");
		}

		if (($billing_model === 'subscription' || $payment_method !== 'credit_card') && $installments > 1) {
			throw new ValidationException("Invalid installment count for this product");
		}

		if ($installments > $max_installments) {
			throw new ValidationException("Invalid installment count for this product");
		}
	}

	/**
	 * Validate credit card and cardholder fields.
	 *
	 * @param array<string, mixed> $input Raw checkout input
	 * @param string $mobile_phone Phone
	 * @param string $postal_code Postal code
	 * @param string $address_number Address number
	 * @return void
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
