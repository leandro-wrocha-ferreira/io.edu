<?php

namespace tests\unit\mocks\repositories;

use app\domain\sales\Charge;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\models\dtos\ChargeDatabase;
use app\models\mappers\ChargeMapper;

/**
 * Shared mock repository for Charge tests.
 */
class MockChargeRepository implements ChargeRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Charge
	{
		if (!isset($this->rows[$id])) {
			return null;
		}

		return ChargeMapper::to_entity(new ChargeDatabase($this->rows[$id]));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_account_and_provider_charge(int $payment_account_id, string $provider_charge_id): ?Charge
	{
		foreach ($this->rows as $row) {
			if ((int) $row['payment_account_id'] === $payment_account_id && $row['provider_charge_id'] === $provider_charge_id) {
				return ChargeMapper::to_entity(new ChargeDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_charge_id(string $provider_charge_id): array
	{
		$matched = [];
		foreach ($this->rows as $row) {
			if ($row['provider_charge_id'] === $provider_charge_id) {
				$matched[] = $row;
			}
		}

		return ChargeMapper::to_entities($matched);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_order_id(int $order_id): array
	{
		$matched = [];
		foreach ($this->rows as $row) {
			if ((int) ($row['order_id'] ?? 0) === $order_id) {
				$matched[] = $row;
			}
		}

		return ChargeMapper::to_entities($matched);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_subscription_id(int $subscription_id): array
	{
		$matched = [];
		foreach ($this->rows as $row) {
			if ((int) ($row['subscription_id'] ?? 0) === $subscription_id) {
				$matched[] = $row;
			}
		}

		return ChargeMapper::to_entities($matched);
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Charge $charge): Charge
	{
		if ($charge->get_id() === null) {
			$id = $this->auto_increment++;
			$data = ChargeMapper::to_database_create($charge);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$this->rows[$id] = $data;
			return $this->find_by_id($id);
		}

		$id = $charge->get_id();
		$data = ChargeMapper::to_database_update($charge);
		$this->rows[$id] = array_merge($this->rows[$id], $data, ['updated_at' => date('Y-m-d H:i:s')]);
		return $this->find_by_id($id);
	}
}
