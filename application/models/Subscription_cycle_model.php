<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\sales\SubscriptionCycle;
use app\domain\sales\repositories\SubscriptionCycleRepositoryInterface;
use app\models\dtos\SubscriptionCycleDatabase;
use app\models\mappers\SubscriptionCycleMapper;

/**
 * Subscription cycle model implementing SubscriptionCycleRepositoryInterface.
 */
class Subscription_cycle_model extends MY_Model implements SubscriptionCycleRepositoryInterface
{
	protected string $table = 'subscription_cycles';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Find a cycle by ID.
	 *
	 * @param int $id Cycle ID
	 * @return SubscriptionCycle|null
	 */
	public function find_by_id(int $id): ?SubscriptionCycle
	{
		$row = $this->db
			->where('id', $id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return SubscriptionCycleMapper::to_entity(new SubscriptionCycleDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_subscription_and_provider_cycle(int $subscription_id, string $provider_cycle_id): ?SubscriptionCycle
	{
		$row = $this->db
			->where('subscription_id', $subscription_id)
			->where('provider_cycle_id', $provider_cycle_id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return SubscriptionCycleMapper::to_entity(new SubscriptionCycleDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(SubscriptionCycle $cycle): SubscriptionCycle
	{
		if ($cycle->get_id() === null) {
			$data = SubscriptionCycleMapper::to_database_create($cycle);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $cycle;
		}

		$data = SubscriptionCycleMapper::to_database_update($cycle);
		$this->update($data, ['id' => $cycle->get_id()]);
		return $this->find_by_id((int) $cycle->get_id()) ?? $cycle;
	}
}
