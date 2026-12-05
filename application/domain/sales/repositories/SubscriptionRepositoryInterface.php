<?php

namespace app\domain\sales\repositories;

use app\domain\sales\Subscription;

/**
 * Repository interface for Subscription persistence.
 */
interface SubscriptionRepositoryInterface
{
	/**
	 * Find a subscription by ID.
	 *
	 * @param int $id Subscription ID
	 * @return Subscription|null
	 */
	public function find_by_id(int $id): ?Subscription;

	/**
	 * Find a subscription by originating order ID.
	 *
	 * @param int $order_id Order ID
	 * @return Subscription|null
	 */
	public function find_by_order_id(int $order_id): ?Subscription;

	/**
	 * Find a subscription by external provider subscription ID.
	 *
	 * @param string $provider_subscription_id External subscription ID
	 * @return Subscription|null
	 */
	public function find_by_provider_subscription_id(string $provider_subscription_id): ?Subscription;

	/**
	 * Save (insert or update) a subscription.
	 *
	 * @param Subscription $subscription Subscription entity
	 * @return Subscription
	 */
	public function save(Subscription $subscription): Subscription;
}
