<?php

namespace tests\unit\usecases\sales;

use app\domain\commercial\Product;
use app\domain\commercial\value_objects\BillingModel;
use app\domain\commercial\value_objects\EnabledPaymentMethods;
use app\domain\commercial\value_objects\InstallmentLimit;
use app\domain\commercial\value_objects\Price;
use app\domain\commercial\value_objects\SubscriptionInterval;
use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\ValidationException;
use app\domain\finance\PaymentAccount;
use app\domain\finance\PaymentConfiguration;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;
use app\domain\finance\value_objects\EncryptedSecret;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\domain\sales\Cart;
use app\domain\sales\value_objects\CartStatus;
use app\domain\sales\value_objects\OrderStatus;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\CreateEnrollmentWithSnapshotUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use app\usecases\sales\CheckoutCartUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockPaymentGatewayPort;
use tests\unit\mocks\repositories\MockCartRepository;
use tests\unit\mocks\repositories\MockChargeRepository;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentCurriculumSnapshotRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockLessonBlockRepository;
use tests\unit\mocks\repositories\MockOrderItemRepository;
use tests\unit\mocks\repositories\MockOrderRepository;
use tests\unit\mocks\repositories\MockPaymentAccountRepository;
use tests\unit\mocks\repositories\MockPaymentConfigurationRepository;
use tests\unit\mocks\repositories\MockPaymentCredentialRepository;
use tests\unit\mocks\repositories\MockPaymentCustomerRepository;
use tests\unit\mocks\repositories\MockPaymentProviderRepository;
use tests\unit\mocks\repositories\MockProductPriceVersionRepository;
use tests\unit\mocks\repositories\MockProductRepository;
use tests\unit\mocks\repositories\MockSubscriptionCycleRepository;
use tests\unit\mocks\repositories\MockSubscriptionRepository;
use tests\unit\mocks\repositories\MockTransactionManager;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for CheckoutCartUseCase.
 */
class CheckoutCartUseCaseTest extends TestCase
{
	private MockTransactionManager $transaction;
	private MockCartRepository $cart_repository;
	private MockOrderRepository $order_repository;
	private MockOrderItemRepository $order_item_repository;
	private MockCourseRepository $course_repository;
	private MockProductRepository $product_repository;
	private MockProductPriceVersionRepository $price_version_repository;
	private MockPaymentConfigurationRepository $config_repository;
	private MockPaymentAccountRepository $account_repository;
	private MockPaymentCredentialRepository $credential_repository;
	private MockPaymentProviderRepository $provider_repository;
	private MockPaymentCustomerRepository $customer_repository;
	private MockSubscriptionRepository $subscription_repository;
	private MockSubscriptionCycleRepository $cycle_repository;
	private MockChargeRepository $charge_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockEnrollmentCurriculumSnapshotRepository $snapshot_repository;
	private MockClassRepository $class_repository;
	private MockUserRepository $user_repository;
	private MockPaymentGatewayPort $gateway_port;
	private CheckoutCartUseCase $use_case;

	/**
	 * Set up test dependencies.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->transaction = new MockTransactionManager();
		$this->cart_repository = new MockCartRepository();
		$this->order_repository = new MockOrderRepository();
		$this->order_item_repository = new MockOrderItemRepository();
		$this->course_repository = new MockCourseRepository();
		$this->product_repository = new MockProductRepository();
		$this->price_version_repository = new MockProductPriceVersionRepository();
		$this->config_repository = new MockPaymentConfigurationRepository();
		$this->account_repository = new MockPaymentAccountRepository();
		$this->credential_repository = new MockPaymentCredentialRepository();
		$this->provider_repository = new MockPaymentProviderRepository();
		$this->customer_repository = new MockPaymentCustomerRepository();
		$this->subscription_repository = new MockSubscriptionRepository();
		$this->cycle_repository = new MockSubscriptionCycleRepository();
		$this->charge_repository = new MockChargeRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->snapshot_repository = new MockEnrollmentCurriculumSnapshotRepository();
		$this->class_repository = new MockClassRepository();
		$this->user_repository = new MockUserRepository();
		$this->gateway_port = new MockPaymentGatewayPort();

		$create_enrollment = new CreateEnrollmentWithSnapshotUseCase(
			$this->enrollment_repository,
			$this->snapshot_repository,
			$this->course_repository,
			$this->class_repository,
			new MockCourseModuleRepository(),
			new MockCourseLessonRepository(),
			new MockLessonBlockRepository()
		);
		$activate_enrollment = new ActivateEnrollmentUseCase($this->enrollment_repository, $this->course_repository);
		$update_enrollment = new UpdateEnrollmentStatusUseCase($this->enrollment_repository);

		$this->use_case = new CheckoutCartUseCase(
			$this->transaction,
			$this->cart_repository,
			$this->order_repository,
			$this->order_item_repository,
			$this->course_repository,
			$this->product_repository,
			$this->price_version_repository,
			$this->config_repository,
			$this->account_repository,
			$this->credential_repository,
			$this->provider_repository,
			$this->customer_repository,
			$this->subscription_repository,
			$this->cycle_repository,
			$this->charge_repository,
			$this->enrollment_repository,
			$this->user_repository,
			$this->gateway_port,
			$create_enrollment,
			$activate_enrollment,
			$update_enrollment
		);
	}

	/**
	 * Test empty cart throws ValidationException.
	 *
	 * @return void
	 */
	public function test_empty_cart_throws_validation(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('emptycart@example.com'), 'Secret@123'));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Cart is empty');

		$this->use_case->execute($user->get_id(), ['idempotency_key' => 'idem-empty']);
	}

	/**
	 * Test multi-course free cart generates 1 paid order, 2 order_items, 2 active enrollments, and converts cart.
	 *
	 * @return void
	 */
	public function test_free_multi_course_cart_creates_consolidated_order_and_activates_enrollments(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('free-multi@example.com'), 'Secret@123'));
		$course_one = $this->create_active_course('Curso Free 1');
		$course_two = $this->create_active_course('Curso Free 2');
		$product_one = $this->product_repository->save(Product::create($course_one->get_id(), true));
		$product_two = $this->product_repository->save(Product::create($course_two->get_id(), true));

		$cart = Cart::create($user->get_id());
		$cart->add_item($course_one->get_id(), $product_one->get_id());
		$cart->add_item($course_two->get_id(), $product_two->get_id());
		$cart = $this->cart_repository->save($cart);

		$result = $this->use_case->execute($user->get_id(), ['idempotency_key' => 'idem-free-multi']);

		$this->assertSame(0, $this->gateway_port->create_order_calls);
		$this->assertCount(1, $result['orders']);
		$this->assertCount(2, $result['enrollments']);

		$order = $result['orders'][0];
		$this->assertNull($order->get_course_id());
		$this->assertNull($order->get_product_id());
		$this->assertSame(OrderStatus::PAID, (string) $order->get_status());
		$this->assertCount(2, $this->order_item_repository->find_by_order_id((int) $order->get_id()));
		$this->assertTrue($result['enrollments'][0]->is_currently_active());
		$this->assertTrue($result['enrollments'][1]->is_currently_active());

		$converted = $this->cart_repository->find_by_id((int) $cart->get_id());
		$this->assertSame(CartStatus::CONVERTED, (string) $converted->get_status());
		$this->assertNull($this->cart_repository->find_active_by_user($user->get_id()));
	}

	/**
	 * Test grouping 2 paid one-time items under same configuration makes 1 gateway call and supports idempotency replay.
	 *
	 * @return void
	 */
	public function test_grouped_one_time_paid_cart_creates_single_order_and_is_idempotent(): void
	{
		$user = $this->user_repository->save(User::create('Maria', new Email('multi-paid@example.com'), 'Secret@123'));
		$config = $this->seed_financial_stack('Config Principal', 'wal_1');

		$course_one = $this->create_active_course('Curso A');
		$product_one = $this->product_repository->save(Product::create(
			$course_one->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(3),
			null,
			null,
			new EnabledPaymentMethods(['pix', 'credit_card']),
			$config->get_id(),
			1
		));

		$course_two = $this->create_active_course('Curso B');
		$product_two = $this->product_repository->save(Product::create(
			$course_two->get_id(),
			false,
			Price::from_cents(15000),
			BillingModel::one_time(),
			new InstallmentLimit(6),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config->get_id(),
			1
		));

		$cart = Cart::create($user->get_id());
		$cart->add_item($course_one->get_id(), $product_one->get_id());
		$cart->add_item($course_two->get_id(), $product_two->get_id());
		$cart = $this->cart_repository->save($cart);

		$result = $this->use_case->execute($user->get_id(), [
			'idempotency_key' => 'idem-cart-paid-1',
			'payment_method' => 'pix',
			'document' => '52998224725',
		]);

		$this->assertSame(1, $this->gateway_port->create_order_calls);
		$this->assertCount(1, $result['orders']);
		$order = $result['orders'][0];
		$this->assertSame(25000, $order->get_amount_in_cents());
		$this->assertNull($order->get_course_id());
		$this->assertCount(2, $this->order_item_repository->find_by_order_id((int) $order->get_id()));
		$this->assertCount(2, $this->enrollment_repository->find_all_by_order_id((int) $order->get_id()));

		// Idempotent replay with same idempotency_key
		$replay = $this->use_case->execute($user->get_id(), [
			'idempotency_key' => 'idem-cart-paid-1',
			'payment_method' => 'pix',
			'document' => '52998224725',
		]);
		$this->assertSame(1, $this->gateway_port->create_order_calls);
		$this->assertSame($order->get_id(), $replay['orders'][0]->get_id());
	}

	/**
	 * Test mixed cart splits free, one-time, and subscription orders under one batch reference.
	 *
	 * @return void
	 */
	public function test_mixed_cart_splits_free_one_time_and_subscription_orders(): void
	{
		$user = $this->user_repository->save(User::create('Ana', new Email('mixed@example.com'), 'Secret@123'));
		$config = $this->seed_financial_stack('Config Asaas', 'wal_mixed');

		$free_course = $this->create_active_course('Curso Free');
		$free_product = $this->product_repository->save(Product::create($free_course->get_id(), true));

		$paid_course = $this->create_active_course('Curso Avulso');
		$paid_product = $this->product_repository->save(Product::create(
			$paid_course->get_id(),
			false,
			Price::from_cents(12000),
			BillingModel::one_time(),
			new InstallmentLimit(3),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config->get_id(),
			1
		));

		$sub_course = $this->create_active_course('Curso Assinatura');
		$sub_product = $this->product_repository->save(Product::create(
			$sub_course->get_id(),
			false,
			Price::from_cents(8000),
			BillingModel::subscription(),
			new InstallmentLimit(1),
			SubscriptionInterval::monthly(),
			12,
			new EnabledPaymentMethods(['pix']),
			$config->get_id(),
			1
		));

		$cart = Cart::create($user->get_id());
		$cart->add_item($free_course->get_id(), $free_product->get_id());
		$cart->add_item($paid_course->get_id(), $paid_product->get_id());
		$cart->add_item($sub_course->get_id(), $sub_product->get_id());
		$this->cart_repository->save($cart);

		$result = $this->use_case->execute($user->get_id(), [
			'idempotency_key' => 'idem-mixed-1',
			'payment_method' => 'pix',
			'document' => '52998224725',
		]);

		$this->assertSame(1, $this->gateway_port->create_order_calls);
		$this->assertSame(1, $this->gateway_port->create_subscription_calls);
		$this->assertCount(3, $result['orders']);
		$this->assertCount(3, $result['enrollments']);
		$this->assertSame($result['orders'][0]->get_checkout_batch_reference(), $result['orders'][1]->get_checkout_batch_reference());
		$this->assertSame($result['orders'][1]->get_checkout_batch_reference(), $result['orders'][2]->get_checkout_batch_reference());
		$this->assertNotNull($this->subscription_repository->find_by_order_id((int) $result['orders'][2]->get_id()));
	}

	/**
	 * Test partial failure on second payment group keeps first order valid, marks second failed, and retains item in cart.
	 *
	 * @return void
	 */
	public function test_partial_gateway_failure_preserves_first_order_and_retains_failed_item_in_cart(): void
	{
		$user = $this->user_repository->save(User::create('Lucas', new Email('partial@example.com'), 'Secret@123'));
		$config_one = $this->seed_financial_stack('Conta 1', 'wal_one');
		$config_two = $this->seed_financial_stack('Conta 2', 'wal_two');

		$course_one = $this->create_active_course('Curso Conta 1');
		$product_one = $this->product_repository->save(Product::create(
			$course_one->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(1),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config_one->get_id(),
			1
		));

		$course_two = $this->create_active_course('Curso Conta 2');
		$product_two = $this->product_repository->save(Product::create(
			$course_two->get_id(),
			false,
			Price::from_cents(20000),
			BillingModel::one_time(),
			new InstallmentLimit(1),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config_two->get_id(),
			1
		));

		$cart = Cart::create($user->get_id());
		$cart->add_item($course_one->get_id(), $product_one->get_id());
		$cart->add_item($course_two->get_id(), $product_two->get_id());
		$cart = $this->cart_repository->save($cart);

		$this->gateway_port->order_results_queue = [
			[
				'provider_order_id' => 'ord_ok_1',
				'provider_customer_id' => 'cus_ok_1',
				'status' => 'paid',
				'amount_in_cents' => 10000,
				'charges' => [
					[
						'provider_charge_id' => 'pay_ok_1',
						'provider_order_id' => 'ord_ok_1',
						'payment_method' => 'pix',
						'status' => 'paid',
						'amount_in_cents' => 10000,
						'paid_amount_in_cents' => 10000,
						'paid_at' => date('Y-m-d H:i:s'),
					],
				],
			],
			new ConflictException('Payment gateway communication failed'),
		];

		try {
			$this->use_case->execute($user->get_id(), [
				'idempotency_key' => 'idem-partial-1',
				'payment_method' => 'pix',
				'document' => '52998224725',
			]);
			$this->fail('Expected ConflictException was not thrown.');
		} catch (ConflictException $exception) {
			$user_orders = $this->order_repository->find_all_by_user($user->get_id());
			$this->assertCount(2, $user_orders);

			$paid_order = $this->order_repository->find_by_idempotency_key('idem-partial-1');
			$this->assertSame(OrderStatus::PAID, (string) $paid_order->get_status());
			$this->assertTrue($this->enrollment_repository->find_by_order_id((int) $paid_order->get_id())->is_currently_active());

			$failed_order = $user_orders[0]->get_id() === $paid_order->get_id() ? $user_orders[1] : $user_orders[0];
			$this->assertSame(OrderStatus::FAILED, (string) $failed_order->get_status());
			$this->assertSame(EnrollmentStatus::CANCELED, (string) $this->enrollment_repository->find_by_order_id((int) $failed_order->get_id())->get_status());

			$active_cart = $this->cart_repository->find_active_by_user($user->get_id());
			$this->assertNotNull($active_cart);
			$this->assertSame(1, $active_cart->count_items());
			$this->assertFalse($active_cart->has_item($course_one->get_id()));
			$this->assertTrue($active_cart->has_item($course_two->get_id()));
		}
	}

	/**
	 * Test full class capacity fails atomically in Phase 1 before any gateway call.
	 *
	 * @return void
	 */
	public function test_full_class_fails_atomically_in_phase_one_without_gateway_call(): void
	{
		$user = $this->user_repository->save(User::create('Carlos', new Email('fullphase1@example.com'), 'Secret@123'));
		$config = $this->seed_financial_stack('Config', 'wal_cap');
		$course = $this->create_active_course('Curso Lotado');
		$product = $this->product_repository->save(Product::create(
			$course->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(1),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config->get_id(),
			1
		));
		$full_class = $this->class_repository->save(CourseClass::create(
			$course->get_id(),
			'Turma Única',
			null,
			ClassStatus::open_enrollment(),
			new EnrollmentLimit(EnrollmentLimit::TYPE_LIMITED, 1)
		));
		$this->enrollment_repository->save(Enrollment::create(99, $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::active(), $full_class->get_id()));

		$cart = Cart::create($user->get_id());
		$cart->add_item($course->get_id(), $product->get_id(), $full_class->get_id());
		$this->cart_repository->save($cart);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Selected class has reached maximum student capacity');

		try {
			$this->use_case->execute($user->get_id(), [
				'idempotency_key' => 'idem-full-1',
				'payment_method' => 'pix',
				'document' => '52998224725',
			]);
		} finally {
			$this->assertTrue($this->transaction->was_rolled_back());
			$this->assertSame(0, $this->gateway_port->create_order_calls);
		}
	}

	/**
	 * Test incompatible payment methods across items fails before gateway call.
	 *
	 * @return void
	 */
	public function test_incompatible_payment_methods_throw_validation(): void
	{
		$user = $this->user_repository->save(User::create('Bia', new Email('incompat-chk@example.com'), 'Secret@123'));
		$config = $this->seed_financial_stack('Config', 'wal_inc');

		$course_one = $this->create_active_course('Curso PIX');
		$product_one = $this->product_repository->save(Product::create(
			$course_one->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(1),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config->get_id(),
			1
		));

		$course_two = $this->create_active_course('Curso Boleto');
		$product_two = $this->product_repository->save(Product::create(
			$course_two->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(1),
			null,
			null,
			new EnabledPaymentMethods(['boleto']),
			$config->get_id(),
			1
		));

		$cart = Cart::create($user->get_id());
		$cart->add_item($course_one->get_id(), $product_one->get_id());
		$cart->add_item($course_two->get_id(), $product_two->get_id());
		$cart = $this->cart_repository->save($cart);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Cart items do not share a compatible payment method');

		$this->use_case->execute($user->get_id(), [
			'idempotency_key' => 'idem-incompat-1',
			'payment_method' => 'pix',
			'document' => '52998224725',
		]);
	}

	/**
	 * Create an active course available for sale.
	 *
	 * @param string $title Course title
	 * @return Course
	 */
	private function create_active_course(string $title): Course
	{
		return $this->course_repository->save(Course::create(
			category_id: 1,
			title: $title,
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(20),
			video_min_completion_percentage: 80,
			is_available_for_sale: true
		));
	}

	/**
	 * Seed an active PaymentProvider, PaymentCredential, PaymentAccount, and PaymentConfiguration.
	 *
	 * @param string $name Configuration name
	 * @param string $wallet_id Account identifier
	 * @return PaymentConfiguration
	 */
	private function seed_financial_stack(string $name, string $wallet_id): PaymentConfiguration
	{
		$provider = $this->provider_repository->find_by_slug('asaas')
			?? $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix', 'boleto', 'credit_card'], true));
		$credential = $this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Sandbox Key ' . $wallet_id,
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('x', 32))),
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('y', 32))),
			true
		));
		$account = $this->account_repository->save(PaymentAccount::create(
			$provider->get_id(),
			$credential->get_id(),
			'Conta ' . $wallet_id,
			'sandbox',
			$wallet_id,
			'12345678000195',
			PaymentAccount::STATUS_ACTIVE
		));

		return $this->config_repository->save(PaymentConfiguration::create(
			$name,
			$account->get_id(),
			['pix', 'boleto', 'credit_card'],
			null,
			true
		));
	}
}
