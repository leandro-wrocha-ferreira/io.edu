<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\sales\PaymentWebhookEvent;
use app\domain\sales\repositories\PaymentWebhookEventRepositoryInterface;
use app\models\dtos\PaymentWebhookEventDatabase;
use app\models\mappers\PaymentWebhookEventMapper;

/**
 * Payment webhook event model implementing PaymentWebhookEventRepositoryInterface.
 */
class Payment_webhook_event_model extends MY_Model implements PaymentWebhookEventRepositoryInterface
{
	protected string $table = 'payment_webhook_events';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Find webhook event by ID.
	 *
	 * @param int $id Record ID
	 * @return PaymentWebhookEvent|null
	 */
	public function find_by_id(int $id): ?PaymentWebhookEvent
	{
		$row = $this->db
			->where('id', $id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return PaymentWebhookEventMapper::to_entity(new PaymentWebhookEventDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_and_event_id(string $provider_slug, string $event_id): ?PaymentWebhookEvent
	{
		$row = $this->db
			->where('provider_slug', $provider_slug)
			->where('event_id', $event_id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return PaymentWebhookEventMapper::to_entity(new PaymentWebhookEventDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(PaymentWebhookEvent $event): PaymentWebhookEvent
	{
		if ($event->get_id() === null) {
			$data = PaymentWebhookEventMapper::to_database_create($event);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $event;
		}

		$data = PaymentWebhookEventMapper::to_database_update($event);
		$this->update($data, ['id' => $event->get_id()]);
		return $this->find_by_id((int) $event->get_id()) ?? $event;
	}
}
