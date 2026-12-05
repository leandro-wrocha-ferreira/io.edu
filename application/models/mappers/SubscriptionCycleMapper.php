<?php

namespace app\models\mappers;

use app\domain\sales\SubscriptionCycle;
use app\domain\sales\value_objects\CycleStatus;
use app\models\dtos\SubscriptionCycleDatabase;

/**
 * Mapper for converting between SubscriptionCycleDatabase DTOs and SubscriptionCycle entities.
 */
class SubscriptionCycleMapper
{
	/**
	 * Convert a database DTO into a SubscriptionCycle domain entity.
	 *
	 * @param SubscriptionCycleDatabase $row Raw database DTO
	 * @return SubscriptionCycle
	 */
	public static function to_entity(SubscriptionCycleDatabase $row): SubscriptionCycle
	{
		return SubscriptionCycle::create(
			$row->subscription_id,
			$row->provider_cycle_id,
			$row->sequence,
			$row->starts_at,
			$row->ends_at,
			new CycleStatus($row->status),
			$row->amount_in_cents,
			$row->currency,
			$row->id,
			$row->created_at,
			$row->updated_at
		);
	}

	/**
	 * Map a SubscriptionCycle entity to database array for insert/update.
	 *
	 * @param SubscriptionCycle $cycle Cycle entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(SubscriptionCycle $cycle): array
	{
		return [
			'subscription_id' => $cycle->get_subscription_id(),
			'provider_cycle_id' => $cycle->get_provider_cycle_id(),
			'sequence' => $cycle->get_sequence(),
			'starts_at' => $cycle->get_starts_at()->format('Y-m-d H:i:s'),
			'ends_at' => $cycle->get_ends_at()->format('Y-m-d H:i:s'),
			'status' => (string) $cycle->get_status(),
			'amount_in_cents' => $cycle->get_amount_in_cents(),
			'currency' => $cycle->get_currency(),
		];
	}

	/**
	 * Map a SubscriptionCycle entity to database array for update.
	 *
	 * @param SubscriptionCycle $cycle Cycle entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(SubscriptionCycle $cycle): array
	{
		return self::to_database_create($cycle);
	}
}
