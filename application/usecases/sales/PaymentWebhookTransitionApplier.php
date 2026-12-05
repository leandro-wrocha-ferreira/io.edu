<?php

namespace app\usecases\sales;

use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\UnauthorizedException;
use app\domain\finance\CredentialEncryptionInterface;
use app\domain\finance\repositories\PaymentCredentialRepositoryInterface;
use app\domain\sales\Charge;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\domain\sales\repositories\OrderRepositoryInterface;
use app\domain\sales\repositories\SubscriptionCycleRepositoryInterface;
use app\domain\sales\repositories\SubscriptionRepositoryInterface;
use app\domain\sales\value_objects\ChargeStatus;
use app\domain\sales\value_objects\CycleStatus;
use app\domain\sales\value_objects\SubscriptionStatus;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;

/**
 * Shared application helper for verifying payment webhook signatures and applying charge state transitions.
 */
final class PaymentWebhookTransitionApplier
{
	/**
	 * Verify webhook access token against active credentials of the provider.
	 *
	 * @param PaymentCredentialRepositoryInterface $credential_repository Credential repository
	 * @param CredentialEncryptionInterface $encryption Credential encryption service
	 * @param int $provider_id Payment provider ID
	 * @param string $signature_token Token received in webhook request header
	 * @return void
	 * @throws UnauthorizedException When token is empty or does not match any active credential
	 */
	public static function verify_signature(
		PaymentCredentialRepositoryInterface $credential_repository,
		CredentialEncryptionInterface $encryption,
		int $provider_id,
		string $signature_token
	): void
	{
		if (trim($signature_token) === '') {
			throw new UnauthorizedException("Invalid webhook signature");
		}

		$credentials = $credential_repository->find_by_provider_id($provider_id);
		foreach ($credentials as $credential) {
			if (!$credential->is_active() || $credential->get_webhook_secret() === null) {
				continue;
			}

			$expected = $encryption->decrypt((string) $credential->get_webhook_secret());
			if ($expected !== '' && hash_equals($expected, $signature_token)) {
				return;
			}
		}

		throw new UnauthorizedException("Invalid webhook signature");
	}

	/**
	 * Apply authoritative charge status transitions to Order, Subscription, Cycle, and Enrollment.
	 *
	 * @param Charge $charge Updated charge entity
	 * @param ChargeRepositoryInterface $charge_repository Charge repository
	 * @param OrderRepositoryInterface $order_repository Order repository
	 * @param SubscriptionRepositoryInterface $subscription_repository Subscription repository
	 * @param SubscriptionCycleRepositoryInterface $cycle_repository Subscription cycle repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 * @param ActivateEnrollmentUseCase $activate_enrollment_use_case Activation use case
	 * @param UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case Status update use case
	 * @return void
	 */
	public static function apply(
		Charge $charge,
		ChargeRepositoryInterface $charge_repository,
		OrderRepositoryInterface $order_repository,
		SubscriptionRepositoryInterface $subscription_repository,
		SubscriptionCycleRepositoryInterface $cycle_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		ActivateEnrollmentUseCase $activate_enrollment_use_case,
		UpdateEnrollmentStatusUseCase $update_enrollment_status_use_case
	): void
	{
		$status = $charge->get_status();
		$order = $charge->get_order_id() !== null ? $order_repository->find_by_id($charge->get_order_id()) : null;
		$enrollments = [];
		if ($order !== null) {
			$enrollments = $enrollment_repository->find_all_by_order_id((int) $order->get_id());
		} elseif ($charge->get_subscription_id() !== null) {
			$subscription_enrollment = $enrollment_repository->find_by_subscription_id($charge->get_subscription_id());
			if ($subscription_enrollment !== null) {
				$enrollments[] = $subscription_enrollment;
			}
		}

		$cycle_ends_at = self::sync_subscription_cycle(
			$charge,
			$status,
			$subscription_repository,
			$cycle_repository
		);

		if ($status->is_refunded_or_chargeback()) {
			if ($order !== null) {
				$partial = (string) $status === ChargeStatus::PARTIALLY_REFUNDED;
				$order->mark_refunded($partial);
				$order_repository->save($order);
			}
			foreach ($enrollments as $enrollment) {
				$update_enrollment_status_use_case->execute((int) $enrollment->get_id(), 'refund');
			}
			return;
		}

		if ($status->is_paid()) {
			if ($order !== null) {
				self::update_order_paid_status($charge, $order, $charge_repository, $order_repository);
			}
			foreach ($enrollments as $enrollment) {
				$activate_enrollment_use_case->execute((int) $enrollment->get_id(), $cycle_ends_at);
			}
			return;
		}

		if ($status->is_overdue_or_failed() && $charge->get_subscription_id() !== null) {
			foreach ($enrollments as $enrollment) {
				$update_enrollment_status_use_case->execute((int) $enrollment->get_id(), 'suspend');
			}
		}
	}

	/**
	 * Synchronize subscription and subscription cycle status when applicable.
	 *
	 * @param Charge $charge Charge entity
	 * @param ChargeStatus $status Resolved charge status
	 * @param SubscriptionRepositoryInterface $subscription_repository Subscription repository
	 * @param SubscriptionCycleRepositoryInterface $cycle_repository Cycle repository
	 * @return \DateTime|null Cycle end date when paid
	 */
	private static function sync_subscription_cycle(
		Charge $charge,
		ChargeStatus $status,
		SubscriptionRepositoryInterface $subscription_repository,
		SubscriptionCycleRepositoryInterface $cycle_repository
	): ?\DateTime
	{
		if ($charge->get_subscription_id() === null) {
			return null;
		}

		$subscription = $subscription_repository->find_by_id($charge->get_subscription_id());
		if ($subscription === null || $charge->get_provider_cycle_id() === null) {
			return null;
		}

		$cycle = $cycle_repository->find_by_subscription_and_provider_cycle(
			(int) $subscription->get_id(),
			$charge->get_provider_cycle_id()
		);
		if ($cycle === null) {
			return null;
		}

		$cycle_ends_at = null;
		if ($status->is_paid()) {
			$cycle->update_status(CycleStatus::paid());
			$subscription->sync_from_gateway(
				(string) $subscription->get_provider_subscription_id(),
				SubscriptionStatus::active(),
				$subscription->get_next_due_date(),
				$subscription->get_end_date()
			);
			$subscription_repository->save($subscription);
			$cycle_ends_at = $cycle->get_ends_at();
		} elseif ($status->is_overdue_or_failed()) {
			$cycle_status = (string) $status === ChargeStatus::OVERDUE ? CycleStatus::OVERDUE : CycleStatus::FAILED;
			$cycle->update_status(new CycleStatus($cycle_status));
		} elseif ($status->is_refunded_or_chargeback()) {
			$cycle->update_status(new CycleStatus(CycleStatus::REFUNDED));
		}

		$cycle_repository->save($cycle);

		return $cycle_ends_at;
	}

	/**
	 * Update order payment status based on all order charges.
	 *
	 * @param Charge $charge Paid charge entity
	 * @param \app\domain\sales\Order $order Order entity
	 * @param ChargeRepositoryInterface $charge_repository Charge repository
	 * @param OrderRepositoryInterface $order_repository Order repository
	 * @return void
	 */
	private static function update_order_paid_status(
		Charge $charge,
		\app\domain\sales\Order $order,
		ChargeRepositoryInterface $charge_repository,
		OrderRepositoryInterface $order_repository
	): void
	{
		$order_charges = $charge_repository->find_all_by_order_id((int) $order->get_id());
		$all_paid = true;
		foreach ($order_charges as $order_charge) {
			if (!$order_charge->get_status()->is_paid()) {
				$all_paid = false;
				break;
			}
		}

		if ($all_paid) {
			$order->mark_paid($charge->get_paid_at());
		} else {
			$order->mark_partially_paid($charge->get_paid_at());
		}

		$order_repository->save($order);
	}
}
