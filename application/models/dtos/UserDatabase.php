<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw user record.
 */
final class UserDatabase
{
	public int $id;
	public string $name;
	public string $email;
	public ?string $password;
	public int $is_active;
	public ?string $role;

	/** @var array<string> */
	public array $roles;

	public DateTime $created_at;
	public ?DateTime $updated_at;
	public ?DateTime $deleted_at;
	public ?DateTime $email_verified_at;

	/**
	 * Constructor.
	 *
	 * @param array{id: int|string, name: string, email: string, password?: ?string, is_active: int|string|bool, role?: ?string, roles?: array<string>, created_at?: ?string, updated_at?: ?string, deleted_at?: ?string, email_verified_at?: ?string} $data
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->name = (string) $data['name'];
		$this->email = (string) $data['email'];
		$this->password = isset($data['password']) && $data['password'] !== '' ? (string) $data['password'] : null;
		$this->is_active = !empty($data['is_active']) ? 1 : 0;
		$this->role = !empty($data['role']) ? (string) $data['role'] : null;

		if (isset($data['roles']) && is_array($data['roles'])) {
			$this->roles = array_values(array_unique(array_filter(array_map('strval', $data['roles']))));
		} elseif ($this->role !== null) {
			$this->roles = [$this->role];
		} else {
			$this->roles = [];
		}

		$this->created_at = !empty($data['created_at']) ? new DateTime($data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime($data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime($data['deleted_at']) : null;
		$this->email_verified_at = !empty($data['email_verified_at']) ? new DateTime($data['email_verified_at']) : null;
	}
}
