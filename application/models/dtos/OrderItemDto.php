<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw order_items record.
 */
final class OrderItemDto
{
	public int $id;
	public int $order_id;
	public int $course_id;
	public ?int $class_id;
	public int $product_id;
	public ?int $product_price_version_id;
	public ?int $cost_center_id;
	public int $amount_in_cents;
	public string $currency;
	public array $commercial_snapshot;
	public DateTime $created_at;
	public ?DateTime $updated_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->order_id = (int) $data['order_id'];
		$this->course_id = (int) $data['course_id'];
		$this->class_id = isset($data['class_id']) && $data['class_id'] !== '' ? (int) $data['class_id'] : null;
		$this->product_id = (int) $data['product_id'];
		$this->product_price_version_id = isset($data['product_price_version_id']) && $data['product_price_version_id'] !== ''
			? (int) $data['product_price_version_id']
			: null;
		$this->cost_center_id = isset($data['cost_center_id']) && $data['cost_center_id'] !== ''
			? (int) $data['cost_center_id']
			: null;
		$this->amount_in_cents = (int) $data['amount_in_cents'];
		$this->currency = (string) ($data['currency'] ?? 'BRL');

		$decoded = is_string($data['commercial_snapshot'] ?? null)
			? json_decode($data['commercial_snapshot'], true)
			: ($data['commercial_snapshot'] ?? []);
		$this->commercial_snapshot = is_array($decoded) ? $decoded : [];

		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
