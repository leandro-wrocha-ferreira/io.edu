<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\sales\OrderItem;
use app\domain\sales\repositories\OrderItemRepositoryInterface;
use app\models\mappers\OrderItemMapper;

/**
 * Order item model implementing OrderItemRepositoryInterface.
 */
class Order_item_model extends MY_Model implements OrderItemRepositoryInterface
{
	protected string $table = 'order_items';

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
	public function save_batch(int $order_id, array $items): array
	{
		if (empty($items)) {
			return [];
		}

		$batch = [];
		foreach ($items as $item) {
			if ($item instanceof OrderItem) {
				$batch[] = OrderItemMapper::to_database_create($order_id, $item);
			}
		}

		if (empty($batch)) {
			return [];
		}

		$this->insert_many($batch);

		return $this->find_by_order_id($order_id);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_order_id(int $order_id): array
	{
		$rows = $this->db
			->where('order_id', $order_id)
			->order_by('id', 'ASC')
			->get($this->table)
			->result_array();

		return OrderItemMapper::to_entities($rows);
	}
}
