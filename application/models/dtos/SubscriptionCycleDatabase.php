<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw subscription_cycles record.
 */
final class SubscriptionCycleDatabase
{
	public int $id;
	public int $subscription_id;
	public string $provider_cycle_id;
	public int $sequence;
	public DateTime $starts_at;
	public DateTime $ends_at;
	public string $status;
	public int $amount_in_cents;
	public string $currency;
	public DateTime $created_at;
	public ?DateTime $updated_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->subscription_id = (int) $data['subscription_id'];
		$this->provider_cycle_id = (string) $data['provider_cycle_id'];
		$this->sequence = (int) $data['sequence'];
		$this->starts_at = new DateTime((string) $data['starts_at']);
		$this->ends_at = new DateTime((string) $data['ends_at']);
		$this->status = (string) $data['status'];
		$this->amount_in_cents = (int) $data['amount_in_cents'];
		$this->currency = (string) ($data['currency'] ?? 'BRL');
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
