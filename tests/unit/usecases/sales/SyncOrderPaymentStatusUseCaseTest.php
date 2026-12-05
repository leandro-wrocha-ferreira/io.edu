<?php

namespace tests\unit\usecases\sales;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\finance\PaymentAccount;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;
use app\domain\finance\value_objects\EncryptedSecret;
use app\domain\sales\Charge;
use app\domain\sales\Order;
use app\domain\sales\value_objects\ChargeStatus;
use app\domain\sales\value_objects\OrderStatus;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use app\usecases\sales\SyncOrderPaymentStatusUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockPaymentGatewayPort;
use tests\unit\mocks\repositories\MockChargeRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockOrderRepository;
use tests\unit\mocks\repositories\MockPaymentAccountRepository;
use tests\unit\mocks\repositories\MockPaymentCredentialRepository;
use tests\unit\mocks\repositories\MockPaymentProviderRepository;
use tests\unit\mocks\repositories\MockSubscriptionCycleRepository;
use tests\unit\mocks\repositories\MockSubscriptionRepository;
use tests\unit\mocks\repositories\MockTransactionManager;

/**
 * Unit tests for SyncOrderPaymentStatusUseCase.
 */
class SyncOrderPaymentStatusUseCaseTest extends TestCase
{
	private MockOrderRepository $order_repository;
	private MockChargeRepository $charge_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockPaymentAccountRepository $account_repository;
	private MockPaymentCredentialRepository $credential_repository;
	private MockPaymentProviderRepository $provider_repository;
	private MockPaymentGatewayPort $gateway_port;
	private SyncOrderPaymentStatusUseCase $use_case;

	protected function setUp(): void
	{
		$transaction = new MockTransactionManager();
		$this->order_repository = new MockOrderRepository();
		$this->charge_repository = new MockChargeRepository();
		$subscription_repository = new MockSubscriptionRepository();
		$cycle_repository = new MockSubscriptionCycleRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->account_repository = new MockPaymentAccountRepository();
		$this->credential_repository = new MockPaymentCredentialRepository();
		$this->provider_repository = new MockPaymentProviderRepository();
		$this->gateway_port = new MockPaymentGatewayPort();

		$this->use_case = new SyncOrderPaymentStatusUseCase(
			$transaction,
			$this->order_repository,
			$this->charge_repository,
			$subscription_repository,
			$cycle_repository,
			$this->enrollment_repository,
			$this->account_repository,
			$this->credential_repository,
			$this->provider_repository,
			$this->gateway_port,
			new ActivateEnrollmentUseCase($this->enrollment_repository, $this->course_repository),
			new UpdateEnrollmentStatusUseCase($this->enrollment_repository)
		);
	}

	/**
	 * Test syncing pending PIX charge that was paid on gateway activates order and enrollment.
	 *
	 * @return void
	 */
	public function test_sync_paid_charge_activates_order_and_enrollment(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$cred = $this->credential_repository->save(PaymentCredential::create($provider->get_id(), 'K', 'sandbox', EncryptedSecret::from_encrypted(base64_encode(str_repeat('x', 32)))));
		$account = $this->account_repository->save(PaymentAccount::create($provider->get_id(), $cred->get_id(), 'Acc', 'sandbox'));
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'C', status: CourseStatus::ACTIVE, access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME), workload: new Workload(10)));

		$order = $this->order_repository->save(Order::create('ORD-S', 'idem-s', 10, $course->get_id(), 1, 'one_time', 'pix', 9990, 'BRL', OrderStatus::pending(), 1, null, null, 1, $account->get_id()));
		$this->charge_repository->save(Charge::create($account->get_id(), 'pay_sync_1', 'pix', ChargeStatus::pending(), 9990, 'BRL', $order->get_id()));
		$this->enrollment_repository->save(Enrollment::create(10, $course->get_id(), EnrollmentOrigin::one_time(), EnrollmentStatus::pending_payment(), null, $order->get_id()));

		$this->gateway_port->next_charge_result = [
			'provider_charge_id' => 'pay_sync_1',
			'status' => 'paid',
			'paid_amount_in_cents' => 9990,
			'paid_at' => date('Y-m-d H:i:s'),
		];

		$result = $this->use_case->execute($order->get_id(), 10, false);

		$this->assertSame(OrderStatus::PAID, (string) $result['order']->get_status());
		$this->assertTrue($result['enrollment']->is_currently_active());
	}
}
