<?php

namespace app\models\mappers;

use app\domain\sales\Subscription;
use app\domain\sales\value_objects\SubscriptionStatus;
use app\models\dtos\SubscriptionDatabase;

/**
 * Mapper for converting between SubscriptionDatabase DTOs and Subscription entities.
 */
class SubscriptionMapper
{
	/**
	 * Convert a database DTO into a Subscription domain entity.
	 *
	 * @param SubscriptionDatabase $row Raw database DTO
	 * @return Subscription
	 */
	public static function to_entity(SubscriptionDatabase $row): Subscription
	{
		return Subscription::create(
			$row->order_id,
			$row->reference_id,
			$row->user_id,
			$row->course_id,
			$row->product_id,
			$row->payment_configuration_id,
			$row->payment_account_id,
			$row->payment_customer_id,
			$row->interval,
			$row->payment_method,
			$row->amount_in_cents,
			$row->currency,
			new SubscriptionStatus($row->status),
			$row->class_id,
			$row->cost_center_id,
			$row->provider_subscription_id,
			$row->max_cycles,
			$row->next_due_date,
			$row->end_date,
			$row->canceled_at,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at
		);
	}

	/**
	 * Map a Subscription entity to database array for insert.
	 *
	 * @param Subscription $subscription Subscription entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(Subscription $subscription): array
	{
		return [
			'order_id' => $subscription->get_order_id(),
			'reference_id' => $subscription->get_reference_id(),
			'user_id' => $subscription->get_user_id(),
			'course_id' => $subscription->get_course_id(),
			'class_id' => $subscription->get_class_id(),
			'product_id' => $subscription->get_product_id(),
			'payment_configuration_id' => $subscription->get_payment_configuration_id(),
			'payment_account_id' => $subscription->get_payment_account_id(),
			'cost_center_id' => $subscription->get_cost_center_id(),
			'payment_customer_id' => $subscription->get_payment_customer_id(),
			'provider_subscription_id' => $subscription->get_provider_subscription_id(),
			'status' => (string) $subscription->get_status(),
			'interval' => $subscription->get_interval(),
			'payment_method' => $subscription->get_payment_method(),
			'amount_in_cents' => $subscription->get_amount_in_cents(),
			'currency' => $subscription->get_currency(),
			'max_cycles' => $subscription->get_max_cycles(),
			'next_due_date' => $subscription->get_next_due_date()?->format('Y-m-d H:i:s'),
			'end_date' => $subscription->get_end_date()?->format('Y-m-d H:i:s'),
			'canceled_at' => $subscription->get_canceled_at()?->format('Y-m-d H:i:s'),
		];
	}

	/**
	 * Map a Subscription entity to database array for update.
	 *
	 * @param Subscription $subscription Subscription entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(Subscription $subscription): array
	{
		$data = self::to_database_create($subscription);
		$data['deleted_at'] = $subscription->get_deleted_at()?->format('Y-m-d H:i:s');

		return $data;
	}
}
