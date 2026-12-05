<?php

namespace tests\unit\mocks\repositories;

use app\domain\sales\PaymentWebhookEvent;
use app\domain\sales\repositories\PaymentWebhookEventRepositoryInterface;
use app\models\dtos\PaymentWebhookEventDatabase;
use app\models\mappers\PaymentWebhookEventMapper;

/**
 * Shared mock repository for PaymentWebhookEvent tests.
 */
class MockPaymentWebhookEventRepository implements PaymentWebhookEventRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?PaymentWebhookEvent
	{
		if (!isset($this->rows[$id])) {
			return null;
		}

		return PaymentWebhookEventMapper::to_entity(new PaymentWebhookEventDatabase($this->rows[$id]));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_and_event_id(string $provider_slug, string $event_id): ?PaymentWebhookEvent
	{
		foreach ($this->rows as $row) {
			if ($row['provider_slug'] === $provider_slug && $row['event_id'] === $event_id) {
				return PaymentWebhookEventMapper::to_entity(new PaymentWebhookEventDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(PaymentWebhookEvent $event): PaymentWebhookEvent
	{
		if ($event->get_id() === null) {
			$id = $this->auto_increment++;
			$data = PaymentWebhookEventMapper::to_database_create($event);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$this->rows[$id] = $data;
			return PaymentWebhookEventMapper::to_entity(new PaymentWebhookEventDatabase($data));
		}

		$id = $event->get_id();
		$data = PaymentWebhookEventMapper::to_database_update($event);
		$this->rows[$id] = array_merge($this->rows[$id], $data);
		return PaymentWebhookEventMapper::to_entity(new PaymentWebhookEventDatabase($this->rows[$id]));
	}
}
