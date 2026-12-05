<?php

namespace tests\unit\mocks\repositories;

use app\domain\sales\PaymentCustomer;
use app\domain\sales\repositories\PaymentCustomerRepositoryInterface;
use app\models\dtos\PaymentCustomerDatabase;
use app\models\mappers\PaymentCustomerMapper;

/**
 * Shared mock repository for PaymentCustomer tests.
 */
class MockPaymentCustomerRepository implements PaymentCustomerRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?PaymentCustomer
	{
		if (!isset($this->rows[$id])) {
			return null;
		}

		return PaymentCustomerMapper::to_entity(new PaymentCustomerDatabase($this->rows[$id]));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_user_and_account(int $user_id, int $payment_account_id): ?PaymentCustomer
	{
		foreach ($this->rows as $row) {
			if ((int) $row['user_id'] === $user_id && (int) $row['payment_account_id'] === $payment_account_id) {
				return PaymentCustomerMapper::to_entity(new PaymentCustomerDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_latest_by_user(int $user_id): ?PaymentCustomer
	{
		foreach (array_reverse($this->rows) as $row) {
			if ((int) $row['user_id'] === $user_id) {
				return PaymentCustomerMapper::to_entity(new PaymentCustomerDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(PaymentCustomer $customer): PaymentCustomer
	{
		if ($customer->get_id() === null) {
			$id = $this->auto_increment++;
			$data = PaymentCustomerMapper::to_database_create($customer);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$this->rows[$id] = $data;
			return $this->find_by_id($id);
		}

		$id = $customer->get_id();
		$data = PaymentCustomerMapper::to_database_update($customer);
		$this->rows[$id] = array_merge($this->rows[$id], $data, ['updated_at' => date('Y-m-d H:i:s')]);
		return $this->find_by_id($id);
	}
}
