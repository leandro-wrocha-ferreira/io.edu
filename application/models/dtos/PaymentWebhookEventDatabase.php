<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw payment_webhook_events record.
 */
final class PaymentWebhookEventDatabase
{
	public int $id;
	public string $provider_slug;
	public ?int $payment_account_id;
	public ?string $event_id;
	public string $event_type;
	public ?string $provider_charge_id;
	public ?string $provider_subscription_id;
	public array $payload;
	public string $processing_status;
	public ?string $error_message;
	public ?DateTime $processed_at;
	public DateTime $created_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->provider_slug = (string) $data['provider_slug'];
		$this->payment_account_id = isset($data['payment_account_id']) && $data['payment_account_id'] !== '' ? (int) $data['payment_account_id'] : null;
		$this->event_id = !empty($data['event_id']) ? (string) $data['event_id'] : null;
		$this->event_type = (string) $data['event_type'];
		$this->provider_charge_id = !empty($data['provider_charge_id']) ? (string) $data['provider_charge_id'] : null;
		$this->provider_subscription_id = !empty($data['provider_subscription_id']) ? (string) $data['provider_subscription_id'] : null;

		$decoded = is_string($data['payload'])
			? json_decode($data['payload'], true)
			: $data['payload'];
		$this->payload = is_array($decoded) ? $decoded : [];

		$this->processing_status = (string) $data['processing_status'];
		$this->error_message = !empty($data['error_message']) ? (string) $data['error_message'] : null;
		$this->processed_at = !empty($data['processed_at']) ? new DateTime((string) $data['processed_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
	}
}
