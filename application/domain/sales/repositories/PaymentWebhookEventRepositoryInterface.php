<?php

namespace app\domain\sales\repositories;

use app\domain\sales\PaymentWebhookEvent;

/**
 * Repository interface for PaymentWebhookEvent persistence.
 */
interface PaymentWebhookEventRepositoryInterface
{
	/**
	 * Find a webhook event by its database ID.
	 *
	 * @param int $id Webhook event ID
	 * @return PaymentWebhookEvent|null
	 */
	public function find_by_id(int $id): ?PaymentWebhookEvent;

	/**
	 * Find a webhook event by provider slug and external event ID.
	 *
	 * @param string $provider_slug Provider slug
	 * @param string $event_id External event ID
	 * @return PaymentWebhookEvent|null
	 */
	public function find_by_provider_and_event_id(string $provider_slug, string $event_id): ?PaymentWebhookEvent;

	/**
	 * Save (insert or update) a webhook event.
	 *
	 * @param PaymentWebhookEvent $event Webhook event entity
	 * @return PaymentWebhookEvent
	 */
	public function save(PaymentWebhookEvent $event): PaymentWebhookEvent;
}
