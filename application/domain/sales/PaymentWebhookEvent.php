<?php

namespace app\domain\sales;

use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing a received payment gateway webhook event for auditing and idempotency.
 */
final class PaymentWebhookEvent
{
	public const STATUS_RECEIVED = 'received';
	public const STATUS_PROCESSED = 'processed';
	public const STATUS_IGNORED = 'ignored';
	public const STATUS_FAILED = 'failed';

	private ?int $id = null;
	private string $provider_slug;
	private ?int $payment_account_id = null;
	private ?string $event_id = null;
	private string $event_type;
	private ?string $provider_charge_id = null;
	private ?string $provider_subscription_id = null;
	private array $payload = [];
	private string $processing_status = self::STATUS_RECEIVED;
	private ?string $error_message = null;
	private ?DateTime $processed_at = null;
	private ?DateTime $created_at = null;

	/**
	 * Create a PaymentWebhookEvent domain entity.
	 *
	 * @param string $provider_slug Provider slug
	 * @param string $event_type Event type
	 * @param array<string, mixed> $payload Raw webhook payload
	 * @param int|null $payment_account_id Resolved payment account ID
	 * @param string|null $event_id External event ID
	 * @param string|null $provider_charge_id External charge ID
	 * @param string|null $provider_subscription_id External subscription ID
	 * @param string $processing_status Processing status
	 * @param string|null $error_message Error message if failed
	 * @param DateTime|null $processed_at Processed timestamp
	 * @param int|null $id Record ID
	 * @param DateTime|null $created_at Creation timestamp
	 * @return self
	 * @throws ValidationException When required values are empty
	 */
	public static function create(
		string $provider_slug,
		string $event_type,
		array $payload,
		?int $payment_account_id = null,
		?string $event_id = null,
		?string $provider_charge_id = null,
		?string $provider_subscription_id = null,
		string $processing_status = self::STATUS_RECEIVED,
		?string $error_message = null,
		?DateTime $processed_at = null,
		?int $id = null,
		?DateTime $created_at = null
	): self
	{
		if (trim($provider_slug) === '' || trim($event_type) === '') {
			throw new ValidationException("Validation failed");
		}

		$event = new self();
		$event->id = $id;
		$event->provider_slug = strtolower(trim($provider_slug));
		$event->payment_account_id = $payment_account_id;
		$event->event_id = $event_id !== null && trim($event_id) !== '' ? trim($event_id) : null;
		$event->event_type = trim($event_type);
		$event->provider_charge_id = $provider_charge_id;
		$event->provider_subscription_id = $provider_subscription_id;
		$event->payload = $payload;
		$event->processing_status = $processing_status;
		$event->error_message = $error_message;
		$event->processed_at = $processed_at;
		$event->created_at = $created_at ?? new DateTime();

		return $event;
	}

	/**
	 * Reset event back to received status for re-queuing.
	 *
	 * @return void
	 */
	public function mark_received(): void
	{
		$this->processing_status = self::STATUS_RECEIVED;
		$this->processed_at = null;
		$this->error_message = null;
	}

	/**
	 * Mark event as successfully processed.
	 *
	 * @return void
	 */
	public function mark_processed(): void
	{
		$this->processing_status = self::STATUS_PROCESSED;
		$this->processed_at = new DateTime();
		$this->error_message = null;
	}

	/**
	 * Mark event as ignored.
	 *
	 * @param string|null $reason Optional reason
	 * @return void
	 */
	public function mark_ignored(?string $reason = null): void
	{
		$this->processing_status = self::STATUS_IGNORED;
		$this->processed_at = new DateTime();
		$this->error_message = $reason;
	}

	/**
	 * Mark event as failed.
	 *
	 * @param string $error_message Error description
	 * @return void
	 */
	public function mark_failed(string $error_message): void
	{
		$this->processing_status = self::STATUS_FAILED;
		$this->processed_at = new DateTime();
		$this->error_message = $error_message;
	}

	public function get_id(): ?int
	{
		return $this->id;
	}

	public function get_provider_slug(): string
	{
		return $this->provider_slug;
	}

	public function get_payment_account_id(): ?int
	{
		return $this->payment_account_id;
	}

	public function get_event_id(): ?string
	{
		return $this->event_id;
	}

	public function get_event_type(): string
	{
		return $this->event_type;
	}

	public function get_provider_charge_id(): ?string
	{
		return $this->provider_charge_id;
	}

	public function get_provider_subscription_id(): ?string
	{
		return $this->provider_subscription_id;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_payload(): array
	{
		return $this->payload;
	}

	public function get_processing_status(): string
	{
		return $this->processing_status;
	}

	public function get_error_message(): ?string
	{
		return $this->error_message;
	}

	public function get_processed_at(): ?DateTime
	{
		return $this->processed_at;
	}

	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}
}
