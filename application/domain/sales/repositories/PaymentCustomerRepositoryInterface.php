<?php

namespace app\domain\sales\repositories;

use app\domain\sales\PaymentCustomer;

/**
 * Repository interface for PaymentCustomer persistence.
 */
interface PaymentCustomerRepositoryInterface
{
	/**
	 * Find a payment customer by ID.
	 *
	 * @param int $id Record ID
	 * @return PaymentCustomer|null
	 */
	public function find_by_id(int $id): ?PaymentCustomer;

	/**
	 * Find a payment customer by user and payment account.
	 *
	 * @param int $user_id User ID
	 * @param int $payment_account_id Payment account ID
	 * @return PaymentCustomer|null
	 */
	public function find_by_user_and_account(int $user_id, int $payment_account_id): ?PaymentCustomer;

	/**
	 * Find the latest billing profile for a user across any payment account.
	 *
	 * @param int $user_id User ID
	 * @return PaymentCustomer|null
	 */
	public function find_latest_by_user(int $user_id): ?PaymentCustomer;

	/**
	 * Save (insert or update) a payment customer.
	 *
	 * @param PaymentCustomer $customer PaymentCustomer entity
	 * @return PaymentCustomer
	 */
	public function save(PaymentCustomer $customer): PaymentCustomer;
}
