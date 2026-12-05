<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\sales\Cart;
use app\domain\sales\repositories\CartRepositoryInterface;
use app\domain\sales\value_objects\CartStatus;
use app\models\dtos\CartDto;
use app\models\dtos\CartItemDto;
use app\models\mappers\CartMapper;

/**
 * Cart model implementing CartRepositoryInterface.
 */
class Cart_model extends MY_Model implements CartRepositoryInterface
{
	protected string $table = 'carts';
	private string $items_table = 'cart_items';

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
	public function find_active_by_user(int $user_id): ?Cart
	{
		$row = $this->db
			->where('user_id', $user_id)
			->where('status', CartStatus::ACTIVE)
			->where('deleted_at IS NULL', null, false)
			->order_by('id', 'DESC')
			->limit(1)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		$item_dtos = $this->fetch_item_dtos((int) $row['id']);

		return CartMapper::to_entity(new CartDto($row), $item_dtos);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $cart_id): ?Cart
	{
		$row = $this->db
			->where('id', $cart_id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		$item_dtos = $this->fetch_item_dtos((int) $row['id']);

		return CartMapper::to_entity(new CartDto($row), $item_dtos);
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Cart $cart): Cart
	{
		if ($cart->get_id() === null) {
			$data = CartMapper::to_database_create($cart);
			$cart_id = (int) $this->insert($data);
		} else {
			$cart_id = (int) $cart->get_id();
			$data = CartMapper::to_database_update($cart);
			$this->update($data, ['id' => $cart_id]);
		}

		$this->sync_items($cart_id, $cart->get_items());

		return $this->find_by_id($cart_id) ?? $cart;
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_item(int $cart_id, int $course_id): void
	{
		$this->destroy_many(['cart_id' => $cart_id, 'course_id' => $course_id], $this->items_table);
	}

	/**
	 * {@inheritDoc}
	 */
	public function clear_items(int $cart_id): void
	{
		$this->destroy_many(['cart_id' => $cart_id], $this->items_table);
	}

	/**
	 * Fetch CartItemDto objects for a given cart ID.
	 *
	 * @param int $cart_id Cart ID
	 * @return array<CartItemDto>
	 */
	private function fetch_item_dtos(int $cart_id): array
	{
		$rows = $this->db
			->where('cart_id', $cart_id)
			->order_by('id', 'ASC')
			->get($this->items_table)
			->result_array();

		$dtos = [];
		foreach ($rows as $row) {
			$dtos[] = new CartItemDto($row);
		}

		return $dtos;
	}

	/**
	 * Synchronize persisted cart items against the Cart aggregate's current items.
	 *
	 * @param int $cart_id Cart ID
	 * @param array<\app\domain\sales\CartItem> $items Current CartItem entities
	 * @return void
	 */
	private function sync_items(int $cart_id, array $items): void
	{
		$existing_rows = $this->db
			->where('cart_id', $cart_id)
			->get($this->items_table)
			->result_array();

		$existing_by_course = [];
		foreach ($existing_rows as $existing_row) {
			$existing_by_course[(int) $existing_row['course_id']] = $existing_row;
		}

		$desired_course_ids = [];
		foreach ($items as $item) {
			$course_id = $item->get_course_id();
			$desired_course_ids[$course_id] = true;

			if (isset($existing_by_course[$course_id])) {
				$existing = $existing_by_course[$course_id];
				$existing_class = isset($existing['class_id']) && $existing['class_id'] !== '' ? (int) $existing['class_id'] : null;
				if ((int) $existing['product_id'] !== $item->get_product_id() || $existing_class !== $item->get_class_id()) {
					$this->update(
						CartMapper::item_to_database_update($item),
						['id' => (int) $existing['id']],
						$this->items_table
					);
				}
			} else {
				$this->insert(CartMapper::item_to_database_create($cart_id, $item), $this->items_table);
			}
		}

		foreach ($existing_by_course as $course_id => $existing_row) {
			if (!isset($desired_course_ids[$course_id])) {
				$this->destroy(['id' => (int) $existing_row['id']], $this->items_table);
			}
		}
	}
}
