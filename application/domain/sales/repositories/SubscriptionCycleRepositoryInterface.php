<?php

namespace app\domain\sales\repositories;

use app\domain\sales\SubscriptionCycle;

/**
 * Repository interface for SubscriptionCycle persistence.
 */
interface SubscriptionCycleRepositoryInterface
{
	/**
	 * Find a cycle by subscription ID and external cycle ID.
	 *
	 * @param int $subscription_id Subscription ID
	 * @param string $provider_cycle_id External cycle ID
	 * @return SubscriptionCycle|null
	 */
	public function find_by_subscription_and_provider_cycle(int $subscription_id, string $provider_cycle_id): ?SubscriptionCycle;

	/**
	 * Save (insert or update) a subscription cycle.
	 *
	 * @param SubscriptionCycle $cycle Cycle entity
	 * @return SubscriptionCycle
	 */
	public function save(SubscriptionCycle $cycle): SubscriptionCycle;
}
