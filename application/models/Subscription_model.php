<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\sales\Subscription;
use app\domain\sales\repositories\SubscriptionRepositoryInterface;
use app\models\dtos\SubscriptionDatabase;
use app\models\mappers\SubscriptionMapper;

/**
 * Subscription model implementing SubscriptionRepositoryInterface.
 */
class Subscription_model extends MY_Model implements SubscriptionRepositoryInterface
{
	protected string $table = 'subscriptions';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Subscription
	{
		$row = $this->db
			->where('id', $id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return SubscriptionMapper::to_entity(new SubscriptionDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_order_id(int $order_id): ?Subscription
	{
		$row = $this->db
			->where('order_id', $order_id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return SubscriptionMapper::to_entity(new SubscriptionDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_subscription_id(string $provider_subscription_id): ?Subscription
	{
		$row = $this->db
			->where('provider_subscription_id', $provider_subscription_id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return SubscriptionMapper::to_entity(new SubscriptionDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Subscription $subscription): Subscription
	{
		if ($subscription->get_id() === null) {
			$data = SubscriptionMapper::to_database_create($subscription);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $subscription;
		}

		$data = SubscriptionMapper::to_database_update($subscription);
		$this->update($data, ['id' => $subscription->get_id()]);
		return $this->find_by_id((int) $subscription->get_id()) ?? $subscription;
	}
}
