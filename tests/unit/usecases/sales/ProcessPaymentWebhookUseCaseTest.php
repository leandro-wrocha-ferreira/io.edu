<?php

namespace tests\unit\usecases\sales;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\UnauthorizedException;
use app\domain\finance\CredentialEncryptionInterface;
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
use app\usecases\sales\ProcessPaymentWebhookUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockPaymentGatewayPort;
use tests\unit\mocks\repositories\MockChargeRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockOrderRepository;
use tests\unit\mocks\repositories\MockPaymentAccountRepository;
use tests\unit\mocks\repositories\MockPaymentCredentialRepository;
use tests\unit\mocks\repositories\MockPaymentProviderRepository;
use tests\unit\mocks\repositories\MockPaymentWebhookEventRepository;
use tests\unit\mocks\repositories\MockSubscriptionCycleRepository;
use tests\unit\mocks\repositories\MockSubscriptionRepository;
use tests\unit\mocks\repositories\MockTransactionManager;

/**
 * Unit tests for ProcessPaymentWebhookUseCase.
 */
class ProcessPaymentWebhookUseCaseTest extends TestCase
{
	private MockPaymentWebhookEventRepository $webhook_repository;
	private MockPaymentCredentialRepository $credential_repository;
	private MockPaymentAccountRepository $account_repository;
	private MockPaymentProviderRepository $provider_repository;
	private MockChargeRepository $charge_repository;
	private MockOrderRepository $order_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockPaymentGatewayPort $gateway_port;
	private ProcessPaymentWebhookUseCase $use_case;

	protected function setUp(): void
	{
		$transaction = new MockTransactionManager();
		$this->webhook_repository = new MockPaymentWebhookEventRepository();
		$this->credential_repository = new MockPaymentCredentialRepository();
		$this->account_repository = new MockPaymentAccountRepository();
		$this->provider_repository = new MockPaymentProviderRepository();
		$this->charge_repository = new MockChargeRepository();
		$this->order_repository = new MockOrderRepository();
		$subscription_repository = new MockSubscriptionRepository();
		$cycle_repository = new MockSubscriptionCycleRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->gateway_port = new MockPaymentGatewayPort();

		$encryption = new class implements CredentialEncryptionInterface {
			public function encrypt(string $plaintext): string
			{
				return base64_encode(str_pad($plaintext, 32, "\0"));
			}
			public function decrypt(string $payload): string
			{
				return rtrim(base64_decode($payload), "\0");
			}
		};

		$this->use_case = new ProcessPaymentWebhookUseCase(
			$transaction,
			$this->webhook_repository,
			$this->credential_repository,
			$this->account_repository,
			$this->provider_repository,
			$this->charge_repository,
			$this->order_repository,
			$subscription_repository,
			$cycle_repository,
			$this->enrollment_repository,
			$encryption,
			$this->gateway_port,
			new ActivateEnrollmentUseCase($this->enrollment_repository, $this->course_repository),
			new UpdateEnrollmentStatusUseCase($this->enrollment_repository)
		);
	}

	/**
	 * Test invalid webhook signature throws UnauthorizedException.
	 *
	 * @return void
	 */
	public function test_invalid_signature_throws_unauthorized(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$this->credential_repository->save(PaymentCredential::create($provider->get_id(), 'K', 'sandbox', EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32))), EncryptedSecret::from_encrypted(base64_encode(str_pad('secret_valid', 32, "\0")))));

		$this->expectException(UnauthorizedException::class);
		$this->use_case->execute('asaas', 'wrong_token', ['id' => 'evt_1', 'event' => 'PAYMENT_RECEIVED']);
	}

	/**
	 * Test valid webhook confirms payment, activates enrollment, and is idempotent on replay.
	 *
	 * @return void
	 */
	public function test_valid_webhook_activates_enrollment_and_is_idempotent(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$cred = $this->credential_repository->save(PaymentCredential::create($provider->get_id(), 'K', 'sandbox', EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32))), EncryptedSecret::from_encrypted(base64_encode(str_pad('secret_valid', 32, "\0")))));
		$account = $this->account_repository->save(PaymentAccount::create($provider->get_id(), $cred->get_id(), 'Acc', 'sandbox'));
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'C', status: CourseStatus::ACTIVE, access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME), workload: new Workload(10)));

		$order = $this->order_repository->save(Order::create('ORD-W', 'idem-w', 10, $course->get_id(), 1, 'one_time', 'pix', 9990, 'BRL', OrderStatus::pending(), 1, null, null, 1, $account->get_id()));
		$this->charge_repository->save(Charge::create($account->get_id(), 'pay_wh_1', 'pix', ChargeStatus::pending(), 9990, 'BRL', $order->get_id()));
		$enrollment = $this->enrollment_repository->save(Enrollment::create(10, $course->get_id(), EnrollmentOrigin::one_time(), EnrollmentStatus::pending_payment(), null, $order->get_id()));

		$this->gateway_port->next_charge_result = [
			'provider_charge_id' => 'pay_wh_1',
			'status' => 'paid',
			'paid_amount_in_cents' => 9990,
			'paid_at' => date('Y-m-d H:i:s'),
		];

		$payload = ['id' => 'evt_100', 'event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_wh_1']];
		$first = $this->use_case->execute('asaas', 'secret_valid', $payload);
		$this->assertSame('processed', $first['status']);
		$this->assertTrue($this->enrollment_repository->find_by_id($enrollment->get_id())->is_currently_active());

		$second = $this->use_case->execute('asaas', 'secret_valid', $payload);
		$this->assertSame('already_processed', $second['status']);
	}

	/**
	 * Test refund webhook revokes active enrollment.
	 *
	 * @return void
	 */
	public function test_refund_webhook_revokes_enrollment(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$cred = $this->credential_repository->save(PaymentCredential::create($provider->get_id(), 'K', 'sandbox', EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32))), EncryptedSecret::from_encrypted(base64_encode(str_pad('secret_valid', 32, "\0")))));
		$account = $this->account_repository->save(PaymentAccount::create($provider->get_id(), $cred->get_id(), 'Acc', 'sandbox'));
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'C', status: CourseStatus::ACTIVE));

		$order = $this->order_repository->save(Order::create('ORD-R', 'idem-r', 10, $course->get_id(), 1, 'one_time', 'pix', 9990, 'BRL', OrderStatus::paid(), 1, null, null, 1, $account->get_id()));
		$this->charge_repository->save(Charge::create($account->get_id(), 'pay_wh_ref', 'pix', ChargeStatus::paid(), 9990, 'BRL', $order->get_id()));
		$enrollment = $this->enrollment_repository->save(Enrollment::create(10, $course->get_id(), EnrollmentOrigin::one_time(), EnrollmentStatus::active(), null, $order->get_id()));

		$this->gateway_port->next_charge_result = [
			'provider_charge_id' => 'pay_wh_ref',
			'status' => 'refunded',
			'refunded_amount_in_cents' => 9990,
			'refunded_at' => date('Y-m-d H:i:s'),
		];

		$this->use_case->execute('asaas', 'secret_valid', ['id' => 'evt_ref_1', 'event' => 'PAYMENT_REFUNDED', 'payment' => ['id' => 'pay_wh_ref']]);

		$updated_enrollment = $this->enrollment_repository->find_by_id($enrollment->get_id());
		$this->assertSame(EnrollmentStatus::REFUNDED, (string) $updated_enrollment->get_status());
		$this->assertFalse($updated_enrollment->is_currently_active());
	}
}
