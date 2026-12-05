<?php

namespace app\models\mappers;

use app\domain\sales\PaymentWebhookEvent;
use app\models\dtos\PaymentWebhookEventDatabase;

/**
 * Mapper for converting between PaymentWebhookEventDatabase DTOs and entities.
 */
class PaymentWebhookEventMapper
{
	/**
	 * Convert a database DTO into a PaymentWebhookEvent domain entity.
	 *
	 * @param PaymentWebhookEventDatabase $row Raw database DTO
	 * @return PaymentWebhookEvent
	 */
	public static function to_entity(PaymentWebhookEventDatabase $row): PaymentWebhookEvent
	{
		return PaymentWebhookEvent::create(
			$row->provider_slug,
			$row->event_type,
			$row->payload,
			$row->payment_account_id,
			$row->event_id,
			$row->provider_charge_id,
			$row->provider_subscription_id,
			$row->processing_status,
			$row->error_message,
			$row->processed_at,
			$row->id,
			$row->created_at
		);
	}

	/**
	 * Map a PaymentWebhookEvent entity to database array for insert/update.
	 *
	 * @param PaymentWebhookEvent $event Webhook event entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(PaymentWebhookEvent $event): array
	{
		return [
			'provider_slug' => $event->get_provider_slug(),
			'payment_account_id' => $event->get_payment_account_id(),
			'event_id' => $event->get_event_id(),
			'event_type' => $event->get_event_type(),
			'provider_charge_id' => $event->get_provider_charge_id(),
			'provider_subscription_id' => $event->get_provider_subscription_id(),
			'payload' => json_encode($event->get_payload(), JSON_UNESCAPED_UNICODE),
			'processing_status' => $event->get_processing_status(),
			'error_message' => $event->get_error_message(),
			'processed_at' => $event->get_processed_at()?->format('Y-m-d H:i:s'),
		];
	}

	/**
	 * Map a PaymentWebhookEvent entity to database array for update.
	 *
	 * @param PaymentWebhookEvent $event Webhook event entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(PaymentWebhookEvent $event): array
	{
		return self::to_database_create($event);
	}
}
