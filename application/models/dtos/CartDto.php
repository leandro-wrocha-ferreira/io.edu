<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw carts record.
 */
final class CartDto
{
	public int $id;
	public int $user_id;
	public string $status;
	public ?DateTime $converted_at;
	public DateTime $created_at;
	public ?DateTime $updated_at;
	public ?DateTime $deleted_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->user_id = (int) $data['user_id'];
		$this->status = (string) ($data['status'] ?? 'active');
		$this->converted_at = !empty($data['converted_at']) ? new DateTime((string) $data['converted_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
