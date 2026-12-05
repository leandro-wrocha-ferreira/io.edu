<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\sales\PaymentCustomer;
use app\domain\sales\repositories\PaymentCustomerRepositoryInterface;
use app\models\dtos\PaymentCustomerDatabase;
use app\models\mappers\PaymentCustomerMapper;

/**
 * Payment customer model implementing PaymentCustomerRepositoryInterface.
 */
class Payment_customer_model extends MY_Model implements PaymentCustomerRepositoryInterface
{
	protected string $table = 'payment_customers';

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
	public function find_by_id(int $id): ?PaymentCustomer
	{
		$row = $this->db
			->where('id', $id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return PaymentCustomerMapper::to_entity(new PaymentCustomerDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_user_and_account(int $user_id, int $payment_account_id): ?PaymentCustomer
	{
		$row = $this->db
			->where('user_id', $user_id)
			->where('payment_account_id', $payment_account_id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return PaymentCustomerMapper::to_entity(new PaymentCustomerDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_latest_by_user(int $user_id): ?PaymentCustomer
	{
		$row = $this->db
			->where('user_id', $user_id)
			->order_by('updated_at', 'DESC')
			->limit(1)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return PaymentCustomerMapper::to_entity(new PaymentCustomerDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(PaymentCustomer $customer): PaymentCustomer
	{
		if ($customer->get_id() === null) {
			$data = PaymentCustomerMapper::to_database_create($customer);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $customer;
		}

		$data = PaymentCustomerMapper::to_database_update($customer);
		$this->update($data, ['id' => $customer->get_id()]);
		return $this->find_by_id((int) $customer->get_id()) ?? $customer;
	}
}
