<?php

namespace tests\unit\mocks\repositories;

use app\domain\sales\repositories\SubscriptionRepositoryInterface;
use app\domain\sales\Subscription;
use app\models\dtos\SubscriptionDatabase;
use app\models\mappers\SubscriptionMapper;

/**
 * Shared mock repository for Subscription tests.
 */
class MockSubscriptionRepository implements SubscriptionRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Subscription
	{
		if (!isset($this->rows[$id]) || !empty($this->rows[$id]['deleted_at'])) {
			return null;
		}

		return SubscriptionMapper::to_entity(new SubscriptionDatabase($this->rows[$id]));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_order_id(int $order_id): ?Subscription
	{
		foreach ($this->rows as $row) {
			if ((int) $row['order_id'] === $order_id && empty($row['deleted_at'])) {
				return SubscriptionMapper::to_entity(new SubscriptionDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_subscription_id(string $provider_subscription_id): ?Subscription
	{
		foreach ($this->rows as $row) {
			if ($row['provider_subscription_id'] === $provider_subscription_id && empty($row['deleted_at'])) {
				return SubscriptionMapper::to_entity(new SubscriptionDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Subscription $subscription): Subscription
	{
		if ($subscription->get_id() === null) {
			$id = $this->auto_increment++;
			$data = SubscriptionMapper::to_database_create($subscription);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$data['deleted_at'] = null;
			$this->rows[$id] = $data;
			return $this->find_by_id($id);
		}

		$id = $subscription->get_id();
		$data = SubscriptionMapper::to_database_update($subscription);
		$this->rows[$id] = array_merge($this->rows[$id], $data, ['updated_at' => date('Y-m-d H:i:s')]);
		return $this->find_by_id($id);
	}
}
