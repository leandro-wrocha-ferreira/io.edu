<?php

namespace app\usecases\sales;

use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\UnauthorizedException;
use app\domain\finance\CredentialEncryptionInterface;
use app\domain\finance\repositories\PaymentAccountRepositoryInterface;
use app\domain\finance\repositories\PaymentCredentialRepositoryInterface;
use app\domain\finance\repositories\PaymentProviderRepositoryInterface;
use app\domain\sales\Charge;
use app\domain\sales\PaymentWebhookEvent;
use app\domain\sales\ports\PaymentGatewayPortInterface;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\domain\sales\repositories\OrderRepositoryInterface;
use app\domain\sales\repositories\PaymentWebhookEventRepositoryInterface;
use app\domain\sales\repositories\SubscriptionCycleRepositoryInterface;
use app\domain\sales\repositories\SubscriptionRepositoryInterface;
use app\domain\sales\value_objects\ChargeStatus;
use app\infrastructure\database\TransactionInterface;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use DateTime;

/**
 * Use case for validating, deduplicating, and processing payment gateway webhooks.
 */
class ProcessPaymentWebhookUseCase
{
	private TransactionInterface $transaction;
	private PaymentWebhookEventRepositoryInterface $webhook_event_repository;
	private PaymentCredentialRepositoryInterface $credential_repository;
	private PaymentAccountRepositoryInterface $account_repository;
	private PaymentProviderRepositoryInterface $provider_repository;
	private ChargeRepositoryInterface $charge_repository;
	private OrderRepositoryInterface $order_repository;
	private SubscriptionRepositoryInterface $subscription_repository;
	private SubscriptionCycleRepositoryInterface $cycle_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;
	private CredentialEncryptionInterface $encryption;
	private PaymentGatewayPortInterface $gateway_port;
	private ActivateEnrollmentUseCase $activate_enrollment_use_case;
	private UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case;

	/**
	 * Constructor.
	 *
	 * @param TransactionInterface $transaction
	 * @param PaymentWebhookEventRepositoryInterface $webhook_event_repository
	 * @param PaymentCredentialRepositoryInterface $credential_repository
	 * @param PaymentAccountRepositoryInterface $account_repository
	 * @param PaymentProviderRepositoryInterface $provider_repository
	 * @param ChargeRepositoryInterface $charge_repository
	 * @param OrderRepositoryInterface $order_repository
	 * @param SubscriptionRepositoryInterface $subscription_repository
	 * @param SubscriptionCycleRepositoryInterface $cycle_repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param CredentialEncryptionInterface $encryption
	 * @param PaymentGatewayPortInterface $gateway_port
	 * @param ActivateEnrollmentUseCase $activate_enrollment_use_case
	 * @param UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case
	 */
	public function __construct(
		TransactionInterface $transaction,
		PaymentWebhookEventRepositoryInterface $webhook_event_repository,
		PaymentCredentialRepositoryInterface $credential_repository,
		PaymentAccountRepositoryInterface $account_repository,
		PaymentProviderRepositoryInterface $provider_repository,
		ChargeRepositoryInterface $charge_repository,
		OrderRepositoryInterface $order_repository,
		SubscriptionRepositoryInterface $subscription_repository,
		SubscriptionCycleRepositoryInterface $cycle_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		CredentialEncryptionInterface $encryption,
		PaymentGatewayPortInterface $gateway_port,
		ActivateEnrollmentUseCase $activate_enrollment_use_case,
		UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case
	)
	{
		$this->transaction = $transaction;
		$this->webhook_event_repository = $webhook_event_repository;
		$this->credential_repository = $credential_repository;
		$this->account_repository = $account_repository;
		$this->provider_repository = $provider_repository;
		$this->charge_repository = $charge_repository;
		$this->order_repository = $order_repository;
		$this->subscription_repository = $subscription_repository;
		$this->cycle_repository = $cycle_repository;
		$this->enrollment_repository = $enrollment_repository;
		$this->encryption = $encryption;
		$this->gateway_port = $gateway_port;
		$this->activate_enrollment_use_case = $activate_enrollment_use_case;
		$this->update_enrollment_status_use_case = $update_enrollment_status_use_case;
	}

	/**
	 * Process an incoming gateway webhook payload idempotently.
	 *
	 * @param string $provider_slug Provider slug (e.g. 'asaas')
	 * @param string $signature_token Token received in webhook header
	 * @param array<string, mixed> $payload Decoded JSON webhook payload
	 * @return array<string, mixed>
	 * @throws UnauthorizedException When webhook signature is invalid
	 */
	public function execute(string $provider_slug, string $signature_token, array $payload): array
	{
		$clean_slug = strtolower(trim($provider_slug));
		$provider = $this->provider_repository->find_by_slug($clean_slug);
		if ($provider === null) {
			throw new UnauthorizedException("Invalid webhook signature");
		}

		$this->verify_webhook_signature((int) $provider->get_id(), $signature_token);

		$event_id = !empty($payload['id']) ? (string) $payload['id'] : null;
		$event_type = (string) ($payload['event'] ?? $payload['type'] ?? 'UNKNOWN');
		$provider_charge_id = !empty($payload['payment']['id']) ? (string) $payload['payment']['id'] : null;
		$provider_subscription_id = !empty($payload['payment']['subscription'])
			? (string) $payload['payment']['subscription']
			: (!empty($payload['subscription']['id']) ? (string) $payload['subscription']['id'] : null);

		if ($event_id !== null) {
			$existing = $this->webhook_event_repository->find_by_provider_and_event_id($clean_slug, $event_id);
			if ($existing !== null && $existing->get_processing_status() === PaymentWebhookEvent::STATUS_PROCESSED) {
				return ['status' => 'already_processed', 'event_id' => $event_id];
			}
		}

		$charge = null;
		if ($provider_charge_id !== null) {
			$matches = $this->charge_repository->find_by_provider_charge_id($provider_charge_id);
			$charge = $matches[0] ?? null;
		}

		$event = PaymentWebhookEvent::create(
			$clean_slug,
			$event_type,
			$payload,
			$charge?->get_payment_account_id(),
			$event_id,
			$provider_charge_id,
			$provider_subscription_id
		);
		$saved_event = $this->webhook_event_repository->save($event);

		if ($charge === null) {
			$saved_event->mark_ignored('Charge not found in local database');
			$this->webhook_event_repository->save($saved_event);
			return ['status' => 'ignored', 'event_id' => $event_id];
		}

		$account = $this->account_repository->find_by_id($charge->get_payment_account_id());
		$credential = $account !== null ? $this->credential_repository->find_by_id($account->get_credential_id()) : null;

		if ($account === null || $credential === null) {
			$saved_event->mark_failed('Payment account or credential not found');
			$this->webhook_event_repository->save($saved_event);
			return ['status' => 'failed', 'event_id' => $event_id];
		}

		// Authoritative fetch from gateway via providers-sdk before mutating local state
		$remote_charge = $this->gateway_port->fetch_charge($provider, $account, $credential, $provider_charge_id);

		$this->transaction->run(function () use ($charge, $remote_charge, $saved_event): void {
			$new_status = new ChargeStatus((string) $remote_charge['status']);
			$charge->sync_from_gateway(
				$new_status,
				$remote_charge['paid_amount_in_cents'] ?? null,
				$remote_charge['refunded_amount_in_cents'] ?? null,
				!empty($remote_charge['paid_at']) ? new DateTime((string) $remote_charge['paid_at']) : null,
				!empty($remote_charge['refunded_at']) ? new DateTime((string) $remote_charge['refunded_at']) : null,
				$remote_charge['payment_url'] ?? null,
				$remote_charge['receipt_url'] ?? null
			);
			$charge = $this->charge_repository->save($charge);

			$this->apply_state_transitions($charge);

			$saved_event->mark_processed();
			$this->webhook_event_repository->save($saved_event);
		});

		return ['status' => 'processed', 'event_id' => $event_id];
	}

	/**
	 * Verify webhook access token against active credentials of the provider.
	 *
	 * @param int $provider_id Provider ID
	 * @param string $signature_token Token from request header
	 * @return void
	 * @throws UnauthorizedException When no credential matches
	 */
	private function verify_webhook_signature(int $provider_id, string $signature_token): void
	{
		PaymentWebhookTransitionApplier::verify_signature(
			$this->credential_repository,
			$this->encryption,
			$provider_id,
			$signature_token
		);
	}

	/**
	 * Apply authoritative charge status transitions to Order, Subscription, Cycle, and Enrollment.
	 *
	 * @param Charge $charge Updated charge entity
	 * @return void
	 */
	private function apply_state_transitions(Charge $charge): void
	{
		PaymentWebhookTransitionApplier::apply(
			$charge,
			$this->charge_repository,
			$this->order_repository,
			$this->subscription_repository,
			$this->cycle_repository,
			$this->enrollment_repository,
			$this->activate_enrollment_use_case,
			$this->update_enrollment_status_use_case
		);
	}
}
