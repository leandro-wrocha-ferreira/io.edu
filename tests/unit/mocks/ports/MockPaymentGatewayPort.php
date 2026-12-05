<?php

namespace tests\unit\mocks\ports;

use app\domain\finance\PaymentAccount;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;
use app\domain\sales\ports\PaymentGatewayPortInterface;

/**
 * Configurable mock payment gateway port for sales unit tests.
 */
class MockPaymentGatewayPort implements PaymentGatewayPortInterface
{
	/** @var array<string, mixed>|null */
	public ?array $next_order_result = null;
	/** @var array<string, mixed>|null */
	public ?array $next_subscription_result = null;
	/** @var array<string, mixed>|null */
	public ?array $next_charge_result = null;
	/** @var array<int, array<string, mixed>|\Throwable> */
	public array $order_results_queue = [];
	/** @var array<int, array<string, mixed>|\Throwable> */
	public array $subscription_results_queue = [];
	public ?\Throwable $next_exception = null;
	public int $create_order_calls = 0;
	public int $create_subscription_calls = 0;

	/**
	 * {@inheritDoc}
	 */
	public function create_one_off_order(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		array $payload
	): array
	{
		$this->create_order_calls++;
		if (!empty($this->order_results_queue)) {
			$queued = array_shift($this->order_results_queue);
			if ($queued instanceof \Throwable) {
				throw $queued;
			}
			return $queued;
		}

		if ($this->next_exception !== null) {
			throw $this->next_exception;
		}

		return $this->next_order_result ?? [
			'provider_order_id' => 'pay_mock_' . $this->create_order_calls,
			'provider_customer_id' => 'cus_mock_001',
			'status' => 'pending',
			'amount_in_cents' => $payload['amount_in_cents'],
			'charges' => [
				[
					'provider_charge_id' => 'pay_mock_' . $this->create_order_calls,
					'provider_order_id' => 'pay_mock_' . $this->create_order_calls,
					'payment_method' => $payload['payment_method'],
					'status' => 'pending',
					'amount_in_cents' => $payload['amount_in_cents'],
					'currency' => 'BRL',
					'pix_copy_paste' => '000201010212mockpix',
					'pix_qr_code_base64' => 'bW9ja3Fy',
					'payment_url' => 'https://sandbox.asaas.com/i/mock',
				],
			],
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_subscription(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		array $payload
	): array
	{
		$this->create_subscription_calls++;
		if (!empty($this->subscription_results_queue)) {
			$queued = array_shift($this->subscription_results_queue);
			if ($queued instanceof \Throwable) {
				throw $queued;
			}
			return $queued;
		}

		if ($this->next_exception !== null) {
			throw $this->next_exception;
		}

		return $this->next_subscription_result ?? [
			'provider_subscription_id' => 'sub_mock_001',
			'provider_customer_id' => 'cus_mock_001',
			'status' => 'active',
			'next_due_date' => date('Y-m-d H:i:s', strtotime('+1 month')),
			'end_date' => null,
			'cycles' => [
				[
					'provider_cycle_id' => 'sub_mock_001_cycle_1',
					'sequence' => 1,
					'starts_at' => date('Y-m-d H:i:s'),
					'ends_at' => date('Y-m-d H:i:s', strtotime('+1 month')),
					'status' => 'pending',
					'amount_in_cents' => $payload['amount_in_cents'],
					'currency' => 'BRL',
				],
			],
			'charges' => [
				[
					'provider_charge_id' => 'pay_sub_mock_001',
					'provider_subscription_id' => 'sub_mock_001',
					'provider_cycle_id' => 'sub_mock_001_cycle_1',
					'payment_method' => $payload['payment_method'],
					'status' => 'pending',
					'amount_in_cents' => $payload['amount_in_cents'],
					'currency' => 'BRL',
				],
			],
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function fetch_charge(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_charge_id
	): array
	{
		if ($this->next_exception !== null) {
			throw $this->next_exception;
		}

		return $this->next_charge_result ?? [
			'provider_charge_id' => $provider_charge_id,
			'status' => 'paid',
			'paid_amount_in_cents' => 10000,
			'paid_at' => date('Y-m-d H:i:s'),
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function fetch_subscription(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_subscription_id
	): array
	{
		return $this->next_subscription_result ?? [];
	}

	/**
	 * {@inheritDoc}
	 */
	public function fetch_order(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_order_id
	): array
	{
		return $this->next_order_result ?? [];
	}
}
