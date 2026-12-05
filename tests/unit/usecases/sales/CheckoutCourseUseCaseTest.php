<?php

namespace tests\unit\usecases\sales;

use app\domain\commercial\Product;
use app\domain\commercial\value_objects\BillingModel;
use app\domain\commercial\value_objects\EnabledPaymentMethods;
use app\domain\commercial\value_objects\InstallmentLimit;
use app\domain\commercial\value_objects\Price;
use app\domain\commercial\value_objects\SubscriptionInterval;
use app\domain\course\Course;
use app\domain\course\CourseLesson;
use app\domain\course\CourseModule;
use app\domain\course\LessonBlock;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\finance\PaymentAccount;
use app\domain\finance\PaymentConfiguration;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;
use app\domain\finance\value_objects\EncryptedSecret;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\domain\sales\value_objects\OrderStatus;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\CreateEnrollmentWithSnapshotUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use app\usecases\sales\CheckoutCourseUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockPaymentGatewayPort;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentCurriculumSnapshotRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockLessonBlockRepository;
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
use tests\unit\mocks\repositories\MockChargeRepository;

/**
 * Unit tests for CheckoutCourseUseCase.
 */
class CheckoutCourseUseCaseTest extends TestCase
{
	private MockTransactionManager $transaction;
	private MockCourseRepository $course_repository;
	private MockProductRepository $product_repository;
	private MockProductPriceVersionRepository $price_version_repository;
	private MockPaymentConfigurationRepository $config_repository;
	private MockPaymentAccountRepository $account_repository;
	private MockPaymentCredentialRepository $credential_repository;
	private MockPaymentProviderRepository $provider_repository;
	private MockPaymentCustomerRepository $customer_repository;
	private MockOrderRepository $order_repository;
	private MockSubscriptionRepository $subscription_repository;
	private MockSubscriptionCycleRepository $cycle_repository;
	private MockChargeRepository $charge_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockEnrollmentCurriculumSnapshotRepository $snapshot_repository;
	private MockUserRepository $user_repository;
	private MockPaymentGatewayPort $gateway_port;
	private CheckoutCourseUseCase $use_case;

	protected function setUp(): void
	{
		$this->transaction = new MockTransactionManager();
		$this->course_repository = new MockCourseRepository();
		$this->product_repository = new MockProductRepository();
		$this->price_version_repository = new MockProductPriceVersionRepository();
		$this->config_repository = new MockPaymentConfigurationRepository();
		$this->account_repository = new MockPaymentAccountRepository();
		$this->credential_repository = new MockPaymentCredentialRepository();
		$this->provider_repository = new MockPaymentProviderRepository();
		$this->customer_repository = new MockPaymentCustomerRepository();
		$this->order_repository = new MockOrderRepository();
		$this->subscription_repository = new MockSubscriptionRepository();
		$this->cycle_repository = new MockSubscriptionCycleRepository();
		$this->charge_repository = new MockChargeRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->snapshot_repository = new MockEnrollmentCurriculumSnapshotRepository();
		$this->user_repository = new MockUserRepository();
		$this->gateway_port = new MockPaymentGatewayPort();

		$class_repository = new MockClassRepository();
		$module_repository = new MockCourseModuleRepository();
		$lesson_repository = new MockCourseLessonRepository();
		$block_repository = new MockLessonBlockRepository();

		$create_enrollment = new CreateEnrollmentWithSnapshotUseCase(
			$this->enrollment_repository,
			$this->snapshot_repository,
			$this->course_repository,
			$class_repository,
			$module_repository,
			$lesson_repository,
			$block_repository
		);
		$activate_enrollment = new ActivateEnrollmentUseCase($this->enrollment_repository, $this->course_repository);
		$update_enrollment = new UpdateEnrollmentStatusUseCase($this->enrollment_repository);

		$this->use_case = new CheckoutCourseUseCase(
			$this->transaction,
			$this->course_repository,
			$this->product_repository,
			$this->price_version_repository,
			$this->config_repository,
			$this->account_repository,
			$this->credential_repository,
			$this->provider_repository,
			$this->customer_repository,
			$this->order_repository,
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
	 * Test free course checkout activates enrollment immediately without gateway call.
	 *
	 * @return void
	 */
	public function test_free_course_checkout_activates_enrollment_without_gateway(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('free@example.com'), 'Secret@123'));
		$course = $this->create_active_course('Curso Gratuito');
		$this->product_repository->save(Product::create($course->get_id(), true));

		$result = $this->use_case->execute($user->get_id(), $course->get_id(), ['idempotency_key' => 'idem-free-1']);

		$this->assertSame(0, $this->gateway_port->create_order_calls);
		$this->assertSame(OrderStatus::PAID, (string) $result['order']->get_status());
		$this->assertTrue($result['enrollment']->is_currently_active());
		$this->assertNotNull($this->snapshot_repository->find_by_enrollment_id($result['enrollment']->get_id()));
	}

	/**
	 * Test PIX one-off checkout creates pending order, charge, and pending enrollment with snapshot.
	 *
	 * @return void
	 */
	public function test_pix_checkout_creates_pending_order_and_snapshot(): void
	{
		$user = $this->user_repository->save(User::create('Maria', new Email('maria@example.com'), 'Secret@123'));
		$config = $this->seed_financial_stack();
		$course = $this->create_active_course('Curso PIX');
		$this->product_repository->save(Product::create(
			$course->get_id(),
			false,
			Price::from_cents(9990),
			BillingModel::one_time(),
			new InstallmentLimit(1),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config->get_id(),
			1
		));

		$result = $this->use_case->execute($user->get_id(), $course->get_id(), [
			'idempotency_key' => 'idem-pix-1',
			'payment_method' => 'pix',
			'document' => '52998224725',
		]);

		$this->assertSame(1, $this->gateway_port->create_order_calls);
		$this->assertSame(OrderStatus::PENDING, (string) $result['order']->get_status());
		$this->assertSame(EnrollmentStatus::PENDING_PAYMENT, (string) $result['enrollment']->get_status());
		$this->assertCount(1, $this->charge_repository->find_all_by_order_id($result['order']->get_id()));

		// Repeated call with same idempotency_key does not call gateway again
		$repeated = $this->use_case->execute($user->get_id(), $course->get_id(), [
			'idempotency_key' => 'idem-pix-1',
			'payment_method' => 'pix',
			'document' => '52998224725',
		]);
		$this->assertSame(1, $this->gateway_port->create_order_calls);
		$this->assertSame($result['order']->get_id(), $repeated['order']->get_id());
	}

	/**
	 * Test installment credit card where 1st installment is immediately paid activates enrollment.
	 *
	 * @return void
	 */
	public function test_installment_credit_card_paid_first_installment_activates_enrollment(): void
	{
		$user = $this->user_repository->save(User::create('João', new Email('joao@example.com'), 'Secret@123'));
		$config = $this->seed_financial_stack();
		$course = $this->create_active_course('Curso Parcelado');
		$this->product_repository->save(Product::create(
			$course->get_id(),
			false,
			Price::from_cents(30000),
			BillingModel::one_time(),
			new InstallmentLimit(3),
			null,
			null,
			new EnabledPaymentMethods(['credit_card']),
			$config->get_id(),
			1
		));

		$this->gateway_port->next_order_result = [
			'provider_order_id' => 'inst_001',
			'provider_customer_id' => 'cus_001',
			'status' => 'partially_paid',
			'amount_in_cents' => 30000,
			'charges' => [
				[
					'provider_charge_id' => 'pay_inst_1',
					'provider_order_id' => 'inst_001',
					'payment_method' => 'credit_card',
					'status' => 'paid',
					'amount_in_cents' => 10000,
					'paid_amount_in_cents' => 10000,
					'installment_number' => 1,
					'paid_at' => date('Y-m-d H:i:s'),
					'card_brand' => 'VISA',
					'card_last_four' => '8829',
				],
				[
					'provider_charge_id' => 'pay_inst_2',
					'provider_order_id' => 'inst_001',
					'payment_method' => 'credit_card',
					'status' => 'pending',
					'amount_in_cents' => 10000,
					'installment_number' => 2,
				],
			],
		];

		$result = $this->use_case->execute($user->get_id(), $course->get_id(), [
			'idempotency_key' => 'idem-card-1',
			'payment_method' => 'credit_card',
			'installments' => 2,
			'document' => '52998224725',
			'mobile_phone' => '11999998888',
			'postal_code' => '01310000',
			'street' => 'Av. Paulista',
			'address_number' => '150',
			'card_holder_name' => 'JOAO SILVA',
			'card_number' => '4111111111118829',
			'card_expiry_month' => '12',
			'card_expiry_year' => '2030',
			'card_cvv' => '123',
		]);

		$this->assertSame(OrderStatus::PARTIALLY_PAID, (string) $result['order']->get_status());
		$this->assertTrue($result['enrollment']->is_currently_active());
	}

	/**
	 * Test subscription checkout persists subscription and cycles.
	 *
	 * @return void
	 */
	public function test_subscription_checkout_creates_subscription_and_cycles(): void
	{
		$user = $this->user_repository->save(User::create('Ana', new Email('ana@example.com'), 'Secret@123'));
		$config = $this->seed_financial_stack();
		$course = $this->create_active_course('Assinatura Semestral');
		$this->product_repository->save(Product::create(
			$course->get_id(),
			false,
			Price::from_cents(15000),
			BillingModel::subscription(),
			new InstallmentLimit(1),
			SubscriptionInterval::semiannual(),
			4,
			new EnabledPaymentMethods(['boleto']),
			$config->get_id(),
			1
		));

		$result = $this->use_case->execute($user->get_id(), $course->get_id(), [
			'idempotency_key' => 'idem-sub-1',
			'payment_method' => 'boleto',
			'document' => '52998224725',
		]);

		$this->assertSame(1, $this->gateway_port->create_subscription_calls);
		$sub = $this->subscription_repository->find_by_order_id($result['order']->get_id());
		$this->assertNotNull($sub);
		$this->assertSame('semiannual', $sub->get_interval());
	}

	/**
	 * Test gateway failure marks order failed and cancels pending enrollment.
	 *
	 * @return void
	 */
	public function test_gateway_failure_marks_order_failed_and_cancels_enrollment(): void
	{
		$user = $this->user_repository->save(User::create('Erro', new Email('erro@example.com'), 'Secret@123'));
		$config = $this->seed_financial_stack();
		$course = $this->create_active_course('Curso Falha');
		$this->product_repository->save(Product::create(
			$course->get_id(),
			false,
			Price::from_cents(9990),
			BillingModel::one_time(),
			new InstallmentLimit(1),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config->get_id(),
			1
		));

		$this->gateway_port->next_exception = new ConflictException('Payment gateway communication failed');

		try {
			$this->use_case->execute($user->get_id(), $course->get_id(), [
				'idempotency_key' => 'idem-fail-1',
				'payment_method' => 'pix',
				'document' => '52998224725',
			]);
			$this->fail('Expected ConflictException was not thrown.');
		} catch (ConflictException $exception) {
			$failed_order = $this->order_repository->find_by_idempotency_key('idem-fail-1');
			$canceled_enrollment = $this->enrollment_repository->find_by_order_id($failed_order->get_id());
			$this->assertSame(OrderStatus::FAILED, (string) $failed_order->get_status());
			$this->assertSame(EnrollmentStatus::CANCELED, (string) $canceled_enrollment->get_status());
		}
	}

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

	private function seed_financial_stack(): PaymentConfiguration
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix', 'boleto', 'credit_card'], true));
		$credential = $this->credential_repository->save(PaymentCredential::create($provider->get_id(), 'Sandbox Key', 'sandbox', EncryptedSecret::from_encrypted(base64_encode(str_repeat('x', 32))), EncryptedSecret::from_encrypted(base64_encode(str_repeat('y', 32))), true));
		$account = $this->account_repository->save(PaymentAccount::create($provider->get_id(), $credential->get_id(), 'Conta Asaas', 'sandbox', 'wal_1', '12345678000195', PaymentAccount::STATUS_ACTIVE));
		return $this->config_repository->save(PaymentConfiguration::create('Perfil Padrão', $account->get_id(), ['pix', 'boleto', 'credit_card'], null, true));
	}
}
