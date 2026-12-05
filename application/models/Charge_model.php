<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\sales\Charge;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\models\dtos\ChargeDatabase;
use app\models\mappers\ChargeMapper;

/**
 * Charge model implementing ChargeRepositoryInterface.
 */
class Charge_model extends MY_Model implements ChargeRepositoryInterface
{
	protected string $table = 'charges';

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
	public function find_by_id(int $id): ?Charge
	{
		$row = $this->db
			->where('id', $id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return ChargeMapper::to_entity(new ChargeDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_account_and_provider_charge(int $payment_account_id, string $provider_charge_id): ?Charge
	{
		$row = $this->db
			->where('payment_account_id', $payment_account_id)
			->where('provider_charge_id', $provider_charge_id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return ChargeMapper::to_entity(new ChargeDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_charge_id(string $provider_charge_id): array
	{
		$rows = $this->db
			->where('provider_charge_id', $provider_charge_id)
			->get($this->table)
			->result_array();

		return ChargeMapper::to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_order_id(int $order_id): array
	{
		$rows = $this->db
			->where('order_id', $order_id)
			->order_by('installment_number', 'ASC')
			->order_by('id', 'ASC')
			->get($this->table)
			->result_array();

		return ChargeMapper::to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_subscription_id(int $subscription_id): array
	{
		$rows = $this->db
			->where('subscription_id', $subscription_id)
			->order_by('id', 'ASC')
			->get($this->table)
			->result_array();

		return ChargeMapper::to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Charge $charge): Charge
	{
		if ($charge->get_id() === null) {
			$data = ChargeMapper::to_database_create($charge);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $charge;
		}

		$data = ChargeMapper::to_database_update($charge);
		$this->update($data, ['id' => $charge->get_id()]);
		return $this->find_by_id((int) $charge->get_id()) ?? $charge;
	}
}
