<?php

namespace app\domain\sales\ports;

use app\domain\finance\PaymentAccount;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;

/**
 * Domain port abstracting payment gateway operations from external SDK implementations.
 */
interface PaymentGatewayPortInterface
{
	/**
	 * Create a one-off payment order and its charges on the external gateway.
	 *
	 * @param PaymentProvider $provider Payment provider entity
	 * @param PaymentAccount $account Payment account entity
	 * @param PaymentCredential $credential Encrypted credential entity
	 * @param array<string, mixed> $payload Normalized order input payload
	 * @return array<string, mixed> Normalized order, customer, and charges payload
	 */
	public function create_one_off_order(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		array $payload
	): array;

	/**
	 * Create a recurring subscription with initial cycle and charges on the external gateway.
	 *
	 * @param PaymentProvider $provider Payment provider entity
	 * @param PaymentAccount $account Payment account entity
	 * @param PaymentCredential $credential Encrypted credential entity
	 * @param array<string, mixed> $payload Normalized subscription input payload
	 * @return array<string, mixed> Normalized subscription, customer, cycles, and charges payload
	 */
	public function create_subscription(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		array $payload
	): array;

	/**
	 * Fetch authoritative charge details from the external gateway.
	 *
	 * @param PaymentProvider $provider Payment provider entity
	 * @param PaymentAccount $account Payment account entity
	 * @param PaymentCredential $credential Encrypted credential entity
	 * @param string $provider_charge_id External charge ID
	 * @return array<string, mixed> Normalized charge payload
	 */
	public function fetch_charge(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_charge_id
	): array;

	/**
	 * Fetch authoritative subscription details (including cycles and charges) from the gateway.
	 *
	 * @param PaymentProvider $provider Payment provider entity
	 * @param PaymentAccount $account Payment account entity
	 * @param PaymentCredential $credential Encrypted credential entity
	 * @param string $provider_subscription_id External subscription ID
	 * @return array<string, mixed> Normalized subscription payload
	 */
	public function fetch_subscription(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_subscription_id
	): array;

	/**
	 * Fetch authoritative order details (including charges) from the gateway.
	 *
	 * @param PaymentProvider $provider Payment provider entity
	 * @param PaymentAccount $account Payment account entity
	 * @param PaymentCredential $credential Encrypted credential entity
	 * @param string $provider_order_id External order ID
	 * @return array<string, mixed> Normalized order payload
	 */
	public function fetch_order(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_order_id
	): array;
}
