<?php

namespace app\usecases\sales;

use app\domain\exceptions\UnauthorizedException;
use app\domain\finance\CredentialEncryptionInterface;
use app\domain\finance\repositories\PaymentCredentialRepositoryInterface;
use app\domain\finance\repositories\PaymentProviderRepositoryInterface;
use app\domain\queue\QueueInterface;
use app\domain\queue\value_objects\QueueName;
use app\domain\sales\PaymentWebhookEvent;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\domain\sales\repositories\PaymentWebhookEventRepositoryInterface;
use app\infrastructure\database\TransactionInterface;
use app\usecases\sales\jobs\ProcessPaymentWebhookJob;

/**
 * Use case for receiving, authenticating, deduplicating, and queuing incoming payment webhooks.
 */
class ReceivePaymentWebhookUseCase
{
	private TransactionInterface $transaction;
	private PaymentWebhookEventRepositoryInterface $webhook_event_repository;
	private PaymentCredentialRepositoryInterface $credential_repository;
	private PaymentProviderRepositoryInterface $provider_repository;
	private ChargeRepositoryInterface $charge_repository;
	private CredentialEncryptionInterface $encryption;
	private QueueInterface $queue;

	/**
	 * Constructor.
	 *
	 * @param TransactionInterface $transaction Database transaction manager
	 * @param PaymentWebhookEventRepositoryInterface $webhook_event_repository Webhook event repository
	 * @param PaymentCredentialRepositoryInterface $credential_repository Payment credential repository
	 * @param PaymentProviderRepositoryInterface $provider_repository Payment provider repository
	 * @param ChargeRepositoryInterface $charge_repository Charge repository
	 * @param CredentialEncryptionInterface $encryption Credential encryption service
	 * @param QueueInterface $queue Queue dispatcher port
	 */
	public function __construct(
		TransactionInterface $transaction,
		PaymentWebhookEventRepositoryInterface $webhook_event_repository,
		PaymentCredentialRepositoryInterface $credential_repository,
		PaymentProviderRepositoryInterface $provider_repository,
		ChargeRepositoryInterface $charge_repository,
		CredentialEncryptionInterface $encryption,
		QueueInterface $queue
	)
	{
		$this->transaction = $transaction;
		$this->webhook_event_repository = $webhook_event_repository;
		$this->credential_repository = $credential_repository;
		$this->provider_repository = $provider_repository;
		$this->charge_repository = $charge_repository;
		$this->encryption = $encryption;
		$this->queue = $queue;
	}

	/**
	 * Authenticate an incoming webhook, persist the event, and dispatch async processing inside one transaction.
	 *
	 * @param string $provider_slug Provider slug (e.g. 'asaas')
	 * @param string $signature_token Token received in webhook request header
	 * @param array<string, mixed> $payload Decoded JSON webhook payload
	 * @return array<string, mixed>
	 * @throws UnauthorizedException When webhook signature or provider is invalid
	 */
	public function execute(string $provider_slug, string $signature_token, array $payload): array
	{
		$clean_slug = strtolower(trim($provider_slug));
		$provider = $this->provider_repository->find_by_slug($clean_slug);
		if ($provider === null) {
			throw new UnauthorizedException("Invalid webhook signature");
		}

		PaymentWebhookTransitionApplier::verify_signature(
			$this->credential_repository,
			$this->encryption,
			(int) $provider->get_id(),
			$signature_token
		);

		$event_id = !empty($payload['id']) ? (string) $payload['id'] : null;
		$event_type = (string) ($payload['event'] ?? $payload['type'] ?? 'UNKNOWN');
		$provider_charge_id = !empty($payload['payment']['id']) ? (string) $payload['payment']['id'] : null;
		$provider_subscription_id = !empty($payload['payment']['subscription'])
			? (string) $payload['payment']['subscription']
			: (!empty($payload['subscription']['id']) ? (string) $payload['subscription']['id'] : null);

		$existing = null;
		if ($event_id !== null) {
			$existing = $this->webhook_event_repository->find_by_provider_and_event_id($clean_slug, $event_id);
			if ($existing !== null) {
				if ($existing->get_processing_status() === PaymentWebhookEvent::STATUS_PROCESSED) {
					return ['status' => 'already_processed', 'event_id' => $event_id];
				}
				if ($existing->get_processing_status() === PaymentWebhookEvent::STATUS_RECEIVED) {
					return ['status' => 'queued', 'event_id' => $event_id];
				}
			}
		}

		$charge = null;
		if ($provider_charge_id !== null) {
			$matches = $this->charge_repository->find_by_provider_charge_id($provider_charge_id);
			$charge = $matches[0] ?? null;
		}

		$saved_event = $this->transaction->run(function () use (
			$existing,
			$clean_slug,
			$event_type,
			$payload,
			$charge,
			$event_id,
			$provider_charge_id,
			$provider_subscription_id
		): PaymentWebhookEvent {
			if ($existing !== null) {
				$existing->mark_received();
				$saved = $this->webhook_event_repository->save($existing);
			} else {
				$event = PaymentWebhookEvent::create(
					$clean_slug,
					$event_type,
					$payload,
					$charge?->get_payment_account_id(),
					$event_id,
					$provider_charge_id,
					$provider_subscription_id
				);
				$saved = $this->webhook_event_repository->save($event);
			}

			$this->queue->dispatch(
				ProcessPaymentWebhookJob::class,
				['webhook_event_id' => (int) $saved->get_id()],
				QueueName::default()
			);

			return $saved;
		});

		return [
			'status' => 'queued',
			'event_id' => $saved_event->get_event_id(),
		];
	}
}
