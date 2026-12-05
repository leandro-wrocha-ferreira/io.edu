<?php

namespace app\usecases\sales\jobs;

use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\ValidationException;
use app\domain\finance\repositories\PaymentAccountRepositoryInterface;
use app\domain\finance\repositories\PaymentCredentialRepositoryInterface;
use app\domain\finance\repositories\PaymentProviderRepositoryInterface;
use app\domain\queue\JobHandlerInterface;
use app\domain\queue\value_objects\JobPayload;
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
use app\usecases\sales\PaymentWebhookTransitionApplier;
use DateTime;

/**
 * Asynchronous job handler for processing queued payment gateway webhook events.
 */
class ProcessPaymentWebhookJob implements JobHandlerInterface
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
	private PaymentGatewayPortInterface $gateway_port;
	private ActivateEnrollmentUseCase $activate_enrollment_use_case;
	private UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case;

	/**
	 * Constructor.
	 *
	 * @param TransactionInterface $transaction Database transaction manager
	 * @param PaymentWebhookEventRepositoryInterface $webhook_event_repository Webhook event repository
	 * @param PaymentCredentialRepositoryInterface $credential_repository Payment credential repository
	 * @param PaymentAccountRepositoryInterface $account_repository Payment account repository
	 * @param PaymentProviderRepositoryInterface $provider_repository Payment provider repository
	 * @param ChargeRepositoryInterface $charge_repository Charge repository
	 * @param OrderRepositoryInterface $order_repository Order repository
	 * @param SubscriptionRepositoryInterface $subscription_repository Subscription repository
	 * @param SubscriptionCycleRepositoryInterface $cycle_repository Subscription cycle repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 * @param PaymentGatewayPortInterface $gateway_port Payment gateway port
	 * @param ActivateEnrollmentUseCase $activate_enrollment_use_case Enrollment activation use case
	 * @param UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case Enrollment status update use case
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
		$this->gateway_port = $gateway_port;
		$this->activate_enrollment_use_case = $activate_enrollment_use_case;
		$this->update_enrollment_status_use_case = $update_enrollment_status_use_case;
	}

	/**
	 * Process the queued PaymentWebhookEvent idempotently.
	 *
	 * @param JobPayload $payload Deserialized job payload containing 'webhook_event_id'
	 * @return void
	 * @throws ValidationException When payload does not contain a valid webhook_event_id
	 */
	public function handle(JobPayload $payload): void
	{
		$webhook_event_id = $payload->get('webhook_event_id');
		if (!is_numeric($webhook_event_id) || (int) $webhook_event_id <= 0) {
			throw new ValidationException("Invalid job payload");
		}

		$event = $this->webhook_event_repository->find_by_id((int) $webhook_event_id);
		if ($event === null) {
			return;
		}

		if (in_array($event->get_processing_status(), [PaymentWebhookEvent::STATUS_PROCESSED, PaymentWebhookEvent::STATUS_IGNORED], true)) {
			return;
		}

		$provider = $this->provider_repository->find_by_slug($event->get_provider_slug());
		if ($provider === null) {
			$event->mark_failed('Payment provider not found');
			$this->webhook_event_repository->save($event);
			return;
		}

		$charge = null;
		if ($event->get_provider_charge_id() !== null) {
			$matches = $this->charge_repository->find_by_provider_charge_id($event->get_provider_charge_id());
			$charge = $matches[0] ?? null;
		}

		if ($charge === null) {
			$event->mark_ignored('Charge not found in local database');
			$this->webhook_event_repository->save($event);
			return;
		}

		$account = $this->account_repository->find_by_id($charge->get_payment_account_id());
		$credential = $account !== null ? $this->credential_repository->find_by_id($account->get_credential_id()) : null;

		if ($account === null || $credential === null) {
			$event->mark_failed('Payment account or credential not found');
			$this->webhook_event_repository->save($event);
			return;
		}

		try {
			$remote_charge = $this->gateway_port->fetch_charge(
				$provider,
				$account,
				$credential,
				(string) $event->get_provider_charge_id()
			);

			$this->transaction->run(function () use ($charge, $remote_charge, $event): void {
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
				$saved_charge = $this->charge_repository->save($charge);

				PaymentWebhookTransitionApplier::apply(
					$saved_charge,
					$this->charge_repository,
					$this->order_repository,
					$this->subscription_repository,
					$this->cycle_repository,
					$this->enrollment_repository,
					$this->activate_enrollment_use_case,
					$this->update_enrollment_status_use_case
				);

				$event->mark_processed();
				$this->webhook_event_repository->save($event);
			});
		} catch (\Throwable $throwable) {
			$event->mark_failed($throwable->getMessage());
			$this->webhook_event_repository->save($event);
			throw $throwable;
		}
	}
}
