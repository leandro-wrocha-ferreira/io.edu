<?php

namespace app\usecases\sales;

use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\finance\repositories\PaymentAccountRepositoryInterface;
use app\domain\finance\repositories\PaymentCredentialRepositoryInterface;
use app\domain\finance\repositories\PaymentProviderRepositoryInterface;
use app\domain\sales\ports\PaymentGatewayPortInterface;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\domain\sales\repositories\OrderRepositoryInterface;
use app\domain\sales\repositories\SubscriptionCycleRepositoryInterface;
use app\domain\sales\repositories\SubscriptionRepositoryInterface;
use app\domain\sales\value_objects\ChargeStatus;
use app\domain\sales\value_objects\CycleStatus;
use app\domain\sales\value_objects\SubscriptionStatus;
use app\infrastructure\database\TransactionInterface;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use DateTime;

/**
 * Use case for polling and synchronizing order payment status directly from the payment gateway.
 */
class SyncOrderPaymentStatusUseCase
{
	private TransactionInterface $transaction;
	private OrderRepositoryInterface $order_repository;
	private ChargeRepositoryInterface $charge_repository;
	private SubscriptionRepositoryInterface $subscription_repository;
	private SubscriptionCycleRepositoryInterface $cycle_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;
	private PaymentAccountRepositoryInterface $payment_account_repository;
	private PaymentCredentialRepositoryInterface $payment_credential_repository;
	private PaymentProviderRepositoryInterface $payment_provider_repository;
	private PaymentGatewayPortInterface $gateway_port;
	private ActivateEnrollmentUseCase $activate_enrollment_use_case;
	private UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case;

	/**
	 * Constructor.
	 *
	 * @param TransactionInterface $transaction
	 * @param OrderRepositoryInterface $order_repository
	 * @param ChargeRepositoryInterface $charge_repository
	 * @param SubscriptionRepositoryInterface $subscription_repository
	 * @param SubscriptionCycleRepositoryInterface $cycle_repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param PaymentAccountRepositoryInterface $payment_account_repository
	 * @param PaymentCredentialRepositoryInterface $payment_credential_repository
	 * @param PaymentProviderRepositoryInterface $payment_provider_repository
	 * @param PaymentGatewayPortInterface $gateway_port
	 * @param ActivateEnrollmentUseCase $activate_enrollment_use_case
	 * @param UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case
	 */
	public function __construct(
		TransactionInterface $transaction,
		OrderRepositoryInterface $order_repository,
		ChargeRepositoryInterface $charge_repository,
		SubscriptionRepositoryInterface $subscription_repository,
		SubscriptionCycleRepositoryInterface $cycle_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		PaymentAccountRepositoryInterface $payment_account_repository,
		PaymentCredentialRepositoryInterface $payment_credential_repository,
		PaymentProviderRepositoryInterface $payment_provider_repository,
		PaymentGatewayPortInterface $gateway_port,
		ActivateEnrollmentUseCase $activate_enrollment_use_case,
		UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case
	)
	{
		$this->transaction = $transaction;
		$this->order_repository = $order_repository;
		$this->charge_repository = $charge_repository;
		$this->subscription_repository = $subscription_repository;
		$this->cycle_repository = $cycle_repository;
		$this->enrollment_repository = $enrollment_repository;
		$this->payment_account_repository = $payment_account_repository;
		$this->payment_credential_repository = $payment_credential_repository;
		$this->payment_provider_repository = $payment_provider_repository;
		$this->gateway_port = $gateway_port;
		$this->activate_enrollment_use_case = $activate_enrollment_use_case;
		$this->update_enrollment_status_use_case = $update_enrollment_status_use_case;
	}

	/**
	 * Synchronize order status from the gateway if still pending.
	 *
	 * @param int $order_id Order ID
	 * @param int $user_id Authenticated user ID
	 * @param bool $is_admin Admin bypass flag
	 * @return array<string, mixed>
	 * @throws NotFoundException When order is not found
	 * @throws ForbiddenException When user does not own the order
	 */
	public function execute(int $order_id, int $user_id, bool $is_admin = false): array
	{
		$order = $this->order_repository->find_by_id($order_id);
		if ($order === null) {
			throw new NotFoundException("Order not found");
		}

		if (!$is_admin && $order->get_user_id() !== $user_id) {
			throw new ForbiddenException("Access forbidden");
		}

		$charges = $this->charge_repository->find_all_by_order_id($order_id);
		$enrollments = $this->enrollment_repository->find_all_by_order_id($order_id);
		$enrollment = $enrollments[0] ?? null;

		if (!$order->get_status()->is_pending() || empty($charges) || $order->get_payment_account_id() === null) {
			return [
				'order' => $order,
				'charges' => $charges,
				'enrollment' => $enrollment,
				'enrollments' => $enrollments,
			];
		}

		$account = $this->payment_account_repository->find_by_id((int) $order->get_payment_account_id());
		$credential = $account !== null ? $this->payment_credential_repository->find_by_id($account->get_credential_id()) : null;
		$provider = $account !== null ? $this->payment_provider_repository->find_by_id($account->get_provider_id()) : null;

		if ($account === null || $credential === null || $provider === null) {
			return [
				'order' => $order,
				'charges' => $charges,
				'enrollment' => $enrollment,
				'enrollments' => $enrollments,
			];
		}

		$remote_charges = [];
		foreach ($charges as $charge) {
			$remote_charges[(string) $charge->get_id()] = $this->gateway_port->fetch_charge(
				$provider,
				$account,
				$credential,
				$charge->get_provider_charge_id()
			);
		}

		return $this->transaction->run(function () use ($order, $charges, $remote_charges, $enrollments): array {
			$any_paid = false;
			$all_paid = true;
			$any_refunded = false;
			$updated_charges = [];

			foreach ($charges as $charge) {
				$remote = $remote_charges[(string) $charge->get_id()] ?? null;
				if ($remote !== null) {
					$charge->sync_from_gateway(
						new ChargeStatus((string) $remote['status']),
						$remote['paid_amount_in_cents'] ?? null,
						$remote['refunded_amount_in_cents'] ?? null,
						!empty($remote['paid_at']) ? new DateTime((string) $remote['paid_at']) : null,
						!empty($remote['refunded_at']) ? new DateTime((string) $remote['refunded_at']) : null,
						$remote['payment_url'] ?? null,
						$remote['receipt_url'] ?? null
					);
					$charge = $this->charge_repository->save($charge);
				}

				$updated_charges[] = $charge;
				if ($charge->get_status()->is_paid()) {
					$any_paid = true;
				} else {
					$all_paid = false;
				}
				if ($charge->get_status()->is_refunded_or_chargeback()) {
					$any_refunded = true;
				}
			}

			$cycle_ends_at = null;
			if ($any_paid && $order->get_billing_model() === 'subscription') {
				$subscription = $this->subscription_repository->find_by_order_id((int) $order->get_id());
				if ($subscription !== null) {
					$subscription->sync_from_gateway((string) $subscription->get_provider_subscription_id(), SubscriptionStatus::active(), $subscription->get_next_due_date(), $subscription->get_end_date());
					$this->subscription_repository->save($subscription);

					foreach ($updated_charges as $updated_charge) {
						if ($updated_charge->get_provider_cycle_id() !== null) {
							$cycle = $this->cycle_repository->find_by_subscription_and_provider_cycle((int) $subscription->get_id(), $updated_charge->get_provider_cycle_id());
							if ($cycle !== null) {
								$cycle->update_status(CycleStatus::paid());
								$this->cycle_repository->save($cycle);
								$cycle_ends_at = $cycle->get_ends_at();
							}
						}
					}
				}
			}

			$updated_enrollments = [];
			if ($any_refunded) {
				$order->mark_refunded(false);
				$order = $this->order_repository->save($order);
				foreach ($enrollments as $enrollment_item) {
					$updated_enrollments[] = $this->update_enrollment_status_use_case->execute((int) $enrollment_item->get_id(), 'refund');
				}
			} elseif ($all_paid && $any_paid) {
				$order->mark_paid();
				$order = $this->order_repository->save($order);
				foreach ($enrollments as $enrollment_item) {
					$updated_enrollments[] = $this->activate_enrollment_use_case->execute((int) $enrollment_item->get_id(), $cycle_ends_at);
				}
			} elseif ($any_paid) {
				$order->mark_partially_paid();
				$order = $this->order_repository->save($order);
				foreach ($enrollments as $enrollment_item) {
					$updated_enrollments[] = $this->activate_enrollment_use_case->execute((int) $enrollment_item->get_id(), $cycle_ends_at);
				}
			}

			$final_enrollments = !empty($updated_enrollments) ? $updated_enrollments : $enrollments;

			return [
				'order' => $order,
				'charges' => $updated_charges,
				'enrollment' => $final_enrollments[0] ?? null,
				'enrollments' => $final_enrollments,
			];
		});
	}
}
