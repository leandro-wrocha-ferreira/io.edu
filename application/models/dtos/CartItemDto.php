<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw cart_items record.
 */
final class CartItemDto
{
	public int $id;
	public int $cart_id;
	public int $course_id;
	public int $product_id;
	public ?int $class_id;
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
		$this->cart_id = (int) $data['cart_id'];
		$this->course_id = (int) $data['course_id'];
		$this->product_id = (int) $data['product_id'];
		$this->class_id = isset($data['class_id']) && $data['class_id'] !== '' ? (int) $data['class_id'] : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
