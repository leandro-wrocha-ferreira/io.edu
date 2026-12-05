<?php

namespace app\domain\sales\repositories;

use app\domain\sales\Charge;

/**
 * Repository interface for Charge persistence.
 */
interface ChargeRepositoryInterface
{
	/**
	 * Find a charge by ID.
	 *
	 * @param int $id Charge ID
	 * @return Charge|null
	 */
	public function find_by_id(int $id): ?Charge;

	/**
	 * Find a charge by payment account ID and external charge ID.
	 *
	 * @param int $payment_account_id Payment account ID
	 * @param string $provider_charge_id External charge ID
	 * @return Charge|null
	 */
	public function find_by_account_and_provider_charge(int $payment_account_id, string $provider_charge_id): ?Charge;

	/**
	 * Find charges by external provider charge ID.
	 *
	 * @param string $provider_charge_id External charge ID
	 * @return array<Charge>
	 */
	public function find_by_provider_charge_id(string $provider_charge_id): array;

	/**
	 * Find all charges belonging to an order.
	 *
	 * @param int $order_id Order ID
	 * @return array<Charge>
	 */
	public function find_all_by_order_id(int $order_id): array;

	/**
	 * Find all charges belonging to a subscription.
	 *
	 * @param int $subscription_id Subscription ID
	 * @return array<Charge>
	 */
	public function find_all_by_subscription_id(int $subscription_id): array;

	/**
	 * Save (insert or update) a charge.
	 *
	 * @param Charge $charge Charge entity
	 * @return Charge
	 */
	public function save(Charge $charge): Charge;
}
