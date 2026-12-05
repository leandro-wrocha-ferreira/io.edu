<?php

namespace app\domain\sales;

use app\domain\exceptions\ValidationException;
use app\domain\sales\value_objects\CycleStatus;
use DateTime;

/**
 * Domain entity representing a billing Cycle within a Subscription.
 */
final class SubscriptionCycle
{
	private ?int $id = null;
	private int $subscription_id;
	private string $provider_cycle_id;
	private int $sequence;
	private DateTime $starts_at;
	private DateTime $ends_at;
	private CycleStatus $status;
	private int $amount_in_cents;
	private string $currency = 'BRL';
	private ?DateTime $created_at = null;
	private ?DateTime $updated_at = null;

	/**
	 * Create a SubscriptionCycle domain entity.
	 *
	 * @param int $subscription_id Local subscription ID
	 * @param string $provider_cycle_id External cycle ID
	 * @param int $sequence Cycle sequence number
	 * @param DateTime $starts_at Cycle start
	 * @param DateTime $ends_at Cycle end
	 * @param CycleStatus $status Cycle status
	 * @param int $amount_in_cents Amount in cents
	 * @param string $currency Currency code
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @return self
	 * @throws ValidationException When required values are invalid
	 */
	public static function create(
		int $subscription_id,
		string $provider_cycle_id,
		int $sequence,
		DateTime $starts_at,
		DateTime $ends_at,
		CycleStatus $status,
		int $amount_in_cents,
		string $currency = 'BRL',
		?int $id = null,
		?DateTime $created_at = null,
		?DateTime $updated_at = null
	): self
	{
		if ($subscription_id <= 0 || trim($provider_cycle_id) === '' || $sequence <= 0) {
			throw new ValidationException("Validation failed");
		}

		$cycle = new self();
		$cycle->id = $id;
		$cycle->subscription_id = $subscription_id;
		$cycle->provider_cycle_id = trim($provider_cycle_id);
		$cycle->sequence = $sequence;
		$cycle->starts_at = $starts_at;
		$cycle->ends_at = $ends_at;
		$cycle->status = $status;
		$cycle->amount_in_cents = $amount_in_cents;
		$cycle->currency = strtoupper(trim($currency)) ?: 'BRL';
		$cycle->created_at = $created_at ?? new DateTime();
		$cycle->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);

		return $cycle;
	}

	/**
	 * Update cycle status and period bounds.
	 *
	 * @param CycleStatus $status New cycle status
	 * @return void
	 */
	public function update_status(CycleStatus $status): void
	{
		$this->status = $status;
		$this->updated_at = new DateTime();
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_subscription_id(): int
	{
		return $this->subscription_id;
	}

	public function get_provider_cycle_id(): string
	{
		return $this->provider_cycle_id;
	}

	public function get_sequence(): int
	{
		return $this->sequence;
	}

	public function get_starts_at(): DateTime
	{
		return $this->starts_at;
	}

	public function get_ends_at(): DateTime
	{
		return $this->ends_at;
	}

	public function get_status(): CycleStatus
	{
		return $this->status;
	}

	public function get_amount_in_cents(): int
	{
		return $this->amount_in_cents;
	}

	public function get_currency(): string
	{
		return $this->currency;
	}

	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}
}
