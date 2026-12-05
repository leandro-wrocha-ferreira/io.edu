<?php

namespace tests\unit\mocks\repositories;

use app\domain\sales\repositories\SubscriptionCycleRepositoryInterface;
use app\domain\sales\SubscriptionCycle;
use app\models\dtos\SubscriptionCycleDatabase;
use app\models\mappers\SubscriptionCycleMapper;

/**
 * Shared mock repository for SubscriptionCycle tests.
 */
class MockSubscriptionCycleRepository implements SubscriptionCycleRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_subscription_and_provider_cycle(int $subscription_id, string $provider_cycle_id): ?SubscriptionCycle
	{
		foreach ($this->rows as $row) {
			if ((int) $row['subscription_id'] === $subscription_id && $row['provider_cycle_id'] === $provider_cycle_id) {
				return SubscriptionCycleMapper::to_entity(new SubscriptionCycleDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(SubscriptionCycle $cycle): SubscriptionCycle
	{
		if ($cycle->get_id() === null) {
			$id = $this->auto_increment++;
			$data = SubscriptionCycleMapper::to_database_create($cycle);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$this->rows[$id] = $data;
			return SubscriptionCycleMapper::to_entity(new SubscriptionCycleDatabase($data));
		}

		$id = $cycle->get_id();
		$data = SubscriptionCycleMapper::to_database_update($cycle);
		$this->rows[$id] = array_merge($this->rows[$id], $data, ['updated_at' => date('Y-m-d H:i:s')]);
		return SubscriptionCycleMapper::to_entity(new SubscriptionCycleDatabase($this->rows[$id]));
	}
}
