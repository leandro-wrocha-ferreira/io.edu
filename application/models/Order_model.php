<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\sales\Order;
use app\domain\sales\repositories\OrderRepositoryInterface;
use app\models\dtos\OrderDatabase;
use app\models\mappers\OrderItemMapper;
use app\models\mappers\OrderMapper;

/**
 * Order model implementing OrderRepositoryInterface.
 */
class Order_model extends MY_Model implements OrderRepositoryInterface
{
	protected string $table = 'orders';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Order
	{
		$row = $this->db
			->where('id', $id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		$order = OrderMapper::to_entity(new OrderDatabase($row));
		return $this->hydrate_single_order_items($order);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_idempotency_key(string $idempotency_key): ?Order
	{
		$row = $this->db
			->where('idempotency_key', $idempotency_key)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		$order = OrderMapper::to_entity(new OrderDatabase($row));
		return $this->hydrate_single_order_items($order);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_provider_order_id(string $provider_order_id): ?Order
	{
		$row = $this->db
			->where('provider_order_id', $provider_order_id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		$order = OrderMapper::to_entity(new OrderDatabase($row));
		return $this->hydrate_single_order_items($order);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_user(int $user_id): array
	{
		$rows = $this->db
			->where('user_id', $user_id)
			->where('deleted_at IS NULL', null, false)
			->order_by('id', 'DESC')
			->get($this->table)
			->result_array();

		return $this->hydrate_orders_items(OrderMapper::to_entities($rows));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_batch_reference(string $batch_reference): array
	{
		$rows = $this->db
			->where('checkout_batch_reference', $batch_reference)
			->where('deleted_at IS NULL', null, false)
			->order_by('id', 'ASC')
			->get($this->table)
			->result_array();

		return $this->hydrate_orders_items(OrderMapper::to_entities($rows));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Order $order): Order
	{
		if ($order->get_id() === null) {
			$data = OrderMapper::to_database_create($order);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $order;
		}

		$data = OrderMapper::to_database_update($order);
		$this->update($data, ['id' => $order->get_id()]);
		return $this->find_by_id((int) $order->get_id()) ?? $order;
	}

	/**
	 * Hydrate order_items onto a single Order entity.
	 *
	 * @param Order $order Order entity
	 * @return Order
	 */
	private function hydrate_single_order_items(Order $order): Order
	{
		$orders = $this->hydrate_orders_items([$order]);
		return $orders[0];
	}

	/**
	 * Batch-hydrate order_items onto a list of Order entities.
	 *
	 * @param array<Order> $orders Order entities
	 * @return array<Order>
	 */
	private function hydrate_orders_items(array $orders): array
	{
		if (empty($orders)) {
			return [];
		}

		$order_ids = [];
		foreach ($orders as $order) {
			if ($order->get_id() !== null) {
				$order_ids[] = (int) $order->get_id();
			}
		}

		if (empty($order_ids)) {
			return $orders;
		}

		$item_rows = $this->db
			->where_in('order_id', $order_ids)
			->order_by('id', 'ASC')
			->get('order_items')
			->result_array();

		$grouped = [];
		foreach ($item_rows as $item_row) {
			$item_entity = OrderItemMapper::to_entities([$item_row])[0];
			$grouped[(int) $item_row['order_id']][] = $item_entity;
		}

		foreach ($orders as $order) {
			$oid = (int) $order->get_id();
			if (isset($grouped[$oid])) {
				$order->attach_items($grouped[$oid]);
			}
		}

		return $orders;
	}
}
