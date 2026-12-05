<?php

namespace tests\unit\usecases\sales;

use app\domain\exceptions\UnauthorizedException;
use app\domain\finance\CredentialEncryptionInterface;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;
use app\domain\finance\value_objects\EncryptedSecret;
use app\domain\sales\Charge;
use app\domain\sales\PaymentWebhookEvent;
use app\domain\sales\value_objects\ChargeStatus;
use app\usecases\sales\jobs\ProcessPaymentWebhookJob;
use app\usecases\sales\ReceivePaymentWebhookUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockQueue;
use tests\unit\mocks\repositories\MockChargeRepository;
use tests\unit\mocks\repositories\MockPaymentCredentialRepository;
use tests\unit\mocks\repositories\MockPaymentProviderRepository;
use tests\unit\mocks\repositories\MockPaymentWebhookEventRepository;
use tests\unit\mocks\repositories\MockTransactionManager;

/**
 * Unit tests for ReceivePaymentWebhookUseCase.
 */
class ReceivePaymentWebhookUseCaseTest extends TestCase
{
	private MockTransactionManager $transaction;
	private MockPaymentWebhookEventRepository $webhook_repository;
	private MockPaymentCredentialRepository $credential_repository;
	private MockPaymentProviderRepository $provider_repository;
	private MockChargeRepository $charge_repository;
	private MockQueue $queue;
	private ReceivePaymentWebhookUseCase $use_case;

	protected function setUp(): void
	{
		parent::setUp();
		$this->transaction = new MockTransactionManager();
		$this->webhook_repository = new MockPaymentWebhookEventRepository();
		$this->credential_repository = new MockPaymentCredentialRepository();
		$this->provider_repository = new MockPaymentProviderRepository();
		$this->charge_repository = new MockChargeRepository();
		$this->queue = new MockQueue();

		$encryption = new class implements CredentialEncryptionInterface
		{
			public function encrypt(string $plaintext): string
			{
				return base64_encode(str_pad($plaintext, 32, "\0"));
			}

			public function decrypt(string $payload): string
			{
				return rtrim(base64_decode($payload), "\0");
			}
		};

		$this->use_case = new ReceivePaymentWebhookUseCase(
			$this->transaction,
			$this->webhook_repository,
			$this->credential_repository,
			$this->provider_repository,
			$this->charge_repository,
			$encryption,
			$this->queue
		);
	}

	/**
	 * Test invalid webhook signature throws UnauthorizedException without queuing any job.
	 *
	 * @return void
	 */
	public function test_invalid_signature_throws_unauthorized_and_does_not_queue(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Asaas Sandbox',
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32))),
			EncryptedSecret::from_encrypted(base64_encode(str_pad('secret_valid', 32, "\0")))
		));

		$this->expectException(UnauthorizedException::class);
		$this->expectExceptionMessage('Invalid webhook signature');

		try {
			$this->use_case->execute('asaas', 'wrong_token', ['id' => 'evt_invalid', 'event' => 'PAYMENT_RECEIVED']);
		} finally {
			$this->assertCount(0, $this->queue->get_dispatched());
		}
	}

	/**
	 * Test valid webhook persists received event and dispatches ProcessPaymentWebhookJob on default queue.
	 *
	 * @return void
	 */
	public function test_valid_webhook_saves_event_and_dispatches_job(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Asaas Sandbox',
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32))),
			EncryptedSecret::from_encrypted(base64_encode(str_pad('secret_valid', 32, "\0")))
		));
		$this->charge_repository->save(Charge::create(7, 'pay_123', 'pix', ChargeStatus::pending(), 9900, 'BRL', 1));

		$result = $this->use_case->execute('asaas', 'secret_valid', [
			'id' => 'evt_queue_1',
			'event' => 'PAYMENT_RECEIVED',
			'payment' => ['id' => 'pay_123'],
		]);

		$this->assertSame(['status' => 'queued', 'event_id' => 'evt_queue_1'], $result);
		$this->assertTrue($this->transaction->was_committed());

		$saved_event = $this->webhook_repository->find_by_provider_and_event_id('asaas', 'evt_queue_1');
		$this->assertNotNull($saved_event);
		$this->assertSame(PaymentWebhookEvent::STATUS_RECEIVED, $saved_event->get_processing_status());
		$this->assertSame(7, $saved_event->get_payment_account_id());

		$this->queue->assert_dispatched(ProcessPaymentWebhookJob::class, 'default');
		$dispatched = $this->queue->get_dispatched();
		$this->assertCount(1, $dispatched);
		$this->assertSame($saved_event->get_id(), $dispatched[0]['payload']['webhook_event_id']);
	}

	/**
	 * Test deduplication returns already_processed for previously processed event IDs without re-queuing.
	 *
	 * @return void
	 */
	public function test_deduplicates_already_processed_event(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Asaas Sandbox',
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32))),
			EncryptedSecret::from_encrypted(base64_encode(str_pad('secret_valid', 32, "\0")))
		));

		$processed_event = PaymentWebhookEvent::create('asaas', 'PAYMENT_RECEIVED', ['id' => 'evt_done'], null, 'evt_done');
		$processed_event->mark_processed();
		$this->webhook_repository->save($processed_event);

		$result = $this->use_case->execute('asaas', 'secret_valid', [
			'id' => 'evt_done',
			'event' => 'PAYMENT_RECEIVED',
		]);

		$this->assertSame(['status' => 'already_processed', 'event_id' => 'evt_done'], $result);
		$this->assertCount(0, $this->queue->get_dispatched());
	}

	/**
	 * Test failed webhook event is reset to received and re-queued when provider resends webhook.
	 *
	 * @return void
	 */
	public function test_failed_event_is_requeued_on_provider_redelivery(): void
	{
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix'], true));
		$this->credential_repository->save(PaymentCredential::create(
			$provider->get_id(),
			'Asaas Sandbox',
			'sandbox',
			EncryptedSecret::from_encrypted(base64_encode(str_repeat('a', 32))),
			EncryptedSecret::from_encrypted(base64_encode(str_pad('secret_valid', 32, "\0")))
		));

		$failed_event = PaymentWebhookEvent::create('asaas', 'PAYMENT_RECEIVED', ['id' => 'evt_retry'], null, 'evt_retry');
		$failed_event->mark_failed('Temporary gateway timeout');
		$saved_failed = $this->webhook_repository->save($failed_event);

		$result = $this->use_case->execute('asaas', 'secret_valid', [
			'id' => 'evt_retry',
			'event' => 'PAYMENT_RECEIVED',
		]);

		$this->assertSame(['status' => 'queued', 'event_id' => 'evt_retry'], $result);
		$reloaded = $this->webhook_repository->find_by_id((int) $saved_failed->get_id());
		$this->assertSame(PaymentWebhookEvent::STATUS_RECEIVED, $reloaded->get_processing_status());
		$this->queue->assert_dispatched(ProcessPaymentWebhookJob::class, 'default');
	}
}
