<?php

namespace tests\unit\usecases\sales\jobs;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\ValidationException;
use app\domain\finance\PaymentAccount;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;
use app\domain\finance\value_objects\EncryptedSecret;
use app\domain\queue\value_objects\JobPayload;
use app\domain\sales\Charge;
use app\domain\sales\Order;
use app\domain\sales\PaymentWebhookEvent;
use app\domain\sales\Subscription;
use app\domain\sales\SubscriptionCycle;
use app\domain\sales\value_objects\ChargeStatus;
use app\domain\sales\value_objects\CycleStatus;
use app\domain\sales\value_objects\OrderStatus;
use app\domain\sales\value_objects\SubscriptionStatus;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use app\usecases\sales\jobs\ProcessPaymentWebhookJob;
use DateTime;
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
 * Unit tests for ProcessPaymentWebhookJob.
 */
class ProcessPaymentWebhookJobTest extends TestCase
{
	private MockPaymentWebhookEventRepository $webhook_repository;
	private MockPaymentCredentialRepository $credential_repository;
	private MockPaymentAccountRepository $account_repository;
	private MockPaymentProviderRepository $provider_repository;
	private MockChargeRepository $charge_repository;
	private MockOrderRepository $order_repository;
	private MockSubscriptionRepository $subscription_repository;
	private MockSubscriptionCycleRepository $cycle_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockPaymentGatewayPort $gateway_port;
	private ProcessPaymentWebhookJob $job_handler;

	protected function setUp(): void
	{
		parent::setUp();
		$transaction = new MockTransactionManager();
		$this->webhook_repository = new MockPaymentWebhookEventRepository();
		$this->credential_repository = new MockPaymentCredentialRepository();
		$this->account_repository = new MockPaymentAccountRepository();
		$this->provider_repository = new MockPaymentProviderRepository();
		$this->charge_repository = new MockChargeRepository();
		$this->order_repository = new MockOrderRepository();
		$this->subscription_repository = new MockSubscriptionRepository();
		$this->cycle_repository = new MockSubscriptionCycleRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->gateway_port = new MockPaymentGatewayPort();

		$this->job_handler = new ProcessPaymentWebhookJob(
			$transaction,
			$this->webhook_repository,
			$this->credential_repository,
			$this->account_repository,
			$this->provider_repository,
			$this->charge_repository,
			$this->order_repository,
			$this->subscription_repository,
			$this->cycle_repository,
			$this->enrollment_repository,
			$this->gateway_port,
			new ActivateEnrollmentUseCase($this->enrollment_repository, $this->course_repository),
			new UpdateEnrollmentStatusUseCase($this->enrollment_repository)
		);
	}

	/**
	 * Test invalid job payload without webhook_event_id throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_payload_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid job payload');

		$this->job_handler->handle(new JobPayload(['wrong_key' => 1]));
	}

	/**
	 * Test paid webhook job fetches gateway status, activates enrollment, and marks event processed.
	 *
	 * @return void
	 */
	public function test_paid_webhook_activates_enrollment_and_marks_event_processed(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$credential = $this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Sandbox',
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32)))
		));
		$account = $this->account_repository->save(PaymentAccount::create($provider->get_id(), $credential->get_id(), 'Main', 'sandbox'));
		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Teste',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(10)
		));
		$order = $this->order_repository->save(Order::create('ORD-1', 'idem-1', 10, $course->get_id(), 1, 'one_time', 'pix', 9900, 'BRL', OrderStatus::pending(), 1, null, null, 1, $account->get_id()));
		$this->charge_repository->save(Charge::create($account->get_id(), 'pay_job_1', 'pix', ChargeStatus::pending(), 9900, 'BRL', $order->get_id()));
		$enrollment = $this->enrollment_repository->save(Enrollment::create(10, $course->get_id(), EnrollmentOrigin::one_time(), EnrollmentStatus::pending_payment(), null, $order->get_id()));

		$event = $this->webhook_repository->save(PaymentWebhookEvent::create(
			'asaas',
			'PAYMENT_RECEIVED',
			['id' => 'evt_job_1', 'payment' => ['id' => 'pay_job_1']],
			$account->get_id(),
			'evt_job_1',
			'pay_job_1'
		));

		$this->gateway_port->next_charge_result = [
			'provider_charge_id' => 'pay_job_1',
			'status' => 'paid',
			'paid_amount_in_cents' => 9900,
			'paid_at' => date('Y-m-d H:i:s'),
		];

		$this->job_handler->handle(new JobPayload(['webhook_event_id' => $event->get_id()]));

		$updated_event = $this->webhook_repository->find_by_id((int) $event->get_id());
		$this->assertSame(PaymentWebhookEvent::STATUS_PROCESSED, $updated_event->get_processing_status());
		$this->assertTrue($this->enrollment_repository->find_by_id((int) $enrollment->get_id())->is_currently_active());
		$this->assertTrue($this->order_repository->find_by_id((int) $order->get_id())->get_status()->is_paid());
	}

	/**
	 * Test refund webhook job marks order and enrollment as refunded.
	 *
	 * @return void
	 */
	public function test_refund_webhook_revokes_enrollment(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$credential = $this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Sandbox',
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32)))
		));
		$account = $this->account_repository->save(PaymentAccount::create($provider->get_id(), $credential->get_id(), 'Main', 'sandbox'));
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso', status: CourseStatus::ACTIVE));
		$order = $this->order_repository->save(Order::create('ORD-2', 'idem-2', 10, $course->get_id(), 1, 'one_time', 'pix', 9900, 'BRL', OrderStatus::paid(), 1, null, null, 1, $account->get_id()));
		$this->charge_repository->save(Charge::create($account->get_id(), 'pay_job_ref', 'pix', ChargeStatus::paid(), 9900, 'BRL', $order->get_id()));
		$enrollment = $this->enrollment_repository->save(Enrollment::create(10, $course->get_id(), EnrollmentOrigin::one_time(), EnrollmentStatus::active(), null, $order->get_id()));

		$event = $this->webhook_repository->save(PaymentWebhookEvent::create(
			'asaas',
			'PAYMENT_REFUNDED',
			['id' => 'evt_job_ref', 'payment' => ['id' => 'pay_job_ref']],
			$account->get_id(),
			'evt_job_ref',
			'pay_job_ref'
		));

		$this->gateway_port->next_charge_result = [
			'provider_charge_id' => 'pay_job_ref',
			'status' => 'refunded',
			'refunded_amount_in_cents' => 9900,
			'refunded_at' => date('Y-m-d H:i:s'),
		];

		$this->job_handler->handle(new JobPayload(['webhook_event_id' => $event->get_id()]));

		$updated_enrollment = $this->enrollment_repository->find_by_id((int) $enrollment->get_id());
		$this->assertSame(EnrollmentStatus::REFUNDED, (string) $updated_enrollment->get_status());
		$this->assertFalse($updated_enrollment->is_currently_active());
	}

	/**
	 * Test overdue subscription webhook suspends active enrollment.
	 *
	 * @return void
	 */
	public function test_overdue_subscription_webhook_suspends_enrollment(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$credential = $this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Sandbox',
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32)))
		));
		$account = $this->account_repository->save(PaymentAccount::create($provider->get_id(), $credential->get_id(), 'Main', 'sandbox'));
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso Sub', status: CourseStatus::ACTIVE));
		$subscription = $this->subscription_repository->save(Subscription::create(
			1,
			'SUB-1',
			10,
			$course->get_id(),
			1,
			1,
			$account->get_id(),
			1,
			'monthly',
			'pix',
			5000,
			'BRL',
			SubscriptionStatus::active(),
			null,
			null,
			'sub_gw_1'
		));
		$cycle = $this->cycle_repository->save(SubscriptionCycle::create(
			(int) $subscription->get_id(),
			'cycle_1',
			1,
			new DateTime('-1 month'),
			new DateTime(),
			CycleStatus::pending(),
			5000
		));
		$this->charge_repository->save(Charge::create(
			$account->get_id(),
			'pay_sub_overdue',
			'pix',
			ChargeStatus::pending(),
			5000,
			'BRL',
			null,
			$subscription->get_id(),
			$cycle->get_id(),
			null,
			'sub_gw_1',
			'cycle_1'
		));
		$enrollment = $this->enrollment_repository->save(Enrollment::create(
			10,
			$course->get_id(),
			EnrollmentOrigin::subscription(),
			EnrollmentStatus::active(),
			null,
			null,
			$subscription->get_id()
		));

		$event = $this->webhook_repository->save(PaymentWebhookEvent::create(
			'asaas',
			'PAYMENT_OVERDUE',
			['id' => 'evt_sub_overdue', 'payment' => ['id' => 'pay_sub_overdue']],
			$account->get_id(),
			'evt_sub_overdue',
			'pay_sub_overdue'
		));

		$this->gateway_port->next_charge_result = [
			'provider_charge_id' => 'pay_sub_overdue',
			'status' => 'overdue',
		];

		$this->job_handler->handle(new JobPayload(['webhook_event_id' => $event->get_id()]));

		$updated_enrollment = $this->enrollment_repository->find_by_id((int) $enrollment->get_id());
		$this->assertSame(EnrollmentStatus::SUSPENDED, (string) $updated_enrollment->get_status());
	}

	/**
	 * Test idempotency when webhook event is missing or already processed.
	 *
	 * @return void
	 */
	public function test_idempotency_for_missing_or_already_processed_event(): void
	{
		$this->gateway_port->next_exception = new \RuntimeException('Gateway should not be called');

		// Missing event silently succeeds
		$this->job_handler->handle(new JobPayload(['webhook_event_id' => 999999]));

		// Already processed event silently succeeds without calling gateway
		$processed_event = PaymentWebhookEvent::create('asaas', 'PAYMENT_RECEIVED', ['id' => 'evt_done'], null, 'evt_done', 'pay_done');
		$processed_event->mark_processed();
		$saved_event = $this->webhook_repository->save($processed_event);

		$this->job_handler->handle(new JobPayload(['webhook_event_id' => $saved_event->get_id()]));
		$this->assertSame(PaymentWebhookEvent::STATUS_PROCESSED, $this->webhook_repository->find_by_id((int) $saved_event->get_id())->get_processing_status());
	}

	/**
	 * Test transient gateway exception marks PaymentWebhookEvent as failed and rethrows to trigger retry.
	 *
	 * @return void
	 */
	public function test_transient_gateway_failure_marks_event_failed_and_rethrows(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$credential = $this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Sandbox',
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32)))
		));
		$account = $this->account_repository->save(PaymentAccount::create($provider->get_id(), $credential->get_id(), 'Main', 'sandbox'));
		$this->charge_repository->save(Charge::create($account->get_id(), 'pay_transient', 'pix', ChargeStatus::pending(), 9900, 'BRL', 1));

		$event = $this->webhook_repository->save(PaymentWebhookEvent::create(
			'asaas',
			'PAYMENT_RECEIVED',
			['id' => 'evt_transient', 'payment' => ['id' => 'pay_transient']],
			$account->get_id(),
			'evt_transient',
			'pay_transient'
		));

		$this->gateway_port->next_exception = new ConflictException('Payment gateway communication failed');

		try {
			$this->job_handler->handle(new JobPayload(['webhook_event_id' => $event->get_id()]));
			$this->fail('Expected ConflictException to be thrown');
		} catch (ConflictException $exception) {
			$this->assertSame('Payment gateway communication failed', $exception->getMessage());
		}

		$updated_event = $this->webhook_repository->find_by_id((int) $event->get_id());
		$this->assertSame(PaymentWebhookEvent::STATUS_FAILED, $updated_event->get_processing_status());
		$this->assertSame('Payment gateway communication failed', $updated_event->get_error_message());
	}

	/**
	 * Test missing local charge marks webhook event as ignored without calling gateway.
	 *
	 * @return void
	 */
	public function test_missing_charge_marks_event_ignored(): void
	{
		$this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));

		$event = $this->webhook_repository->save(PaymentWebhookEvent::create(
			'asaas',
			'PAYMENT_RECEIVED',
			['id' => 'evt_missing_charge', 'payment' => ['id' => 'pay_unknown']],
			null,
			'evt_missing_charge',
			'pay_unknown'
		));

		$this->job_handler->handle(new JobPayload(['webhook_event_id' => $event->get_id()]));

		$updated_event = $this->webhook_repository->find_by_id((int) $event->get_id());
		$this->assertSame(PaymentWebhookEvent::STATUS_IGNORED, $updated_event->get_processing_status());
		$this->assertSame('Charge not found in local database', $updated_event->get_error_message());
	}

	/**
	 * Test missing provider marks webhook event as failed without throwing.
	 *
	 * @return void
	 */
	public function test_missing_provider_marks_event_failed(): void
	{
		$event = $this->webhook_repository->save(PaymentWebhookEvent::create(
			'unknown_provider',
			'PAYMENT_RECEIVED',
			['id' => 'evt_no_provider'],
			null,
			'evt_no_provider',
			'pay_123'
		));

		$this->job_handler->handle(new JobPayload(['webhook_event_id' => $event->get_id()]));

		$updated_event = $this->webhook_repository->find_by_id((int) $event->get_id());
		$this->assertSame(PaymentWebhookEvent::STATUS_FAILED, $updated_event->get_processing_status());
		$this->assertSame('Payment provider not found', $updated_event->get_error_message());
	}
}
