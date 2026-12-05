<?php

namespace app\domain\identity;

use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\Password;
use DateTime;

/**
 * Entity representing a system user.
 *
 * Handles identity creation, password verification,
 * activation state, and soft delete lifecycle.
 */
final class User
{
	/**
	 * Unique identifier.
	 *
	 * @var int|null
	 */
	private ?int $id = null;

	/**
	 * User's full name.
	 *
	 * @var string
	 */
	private string $name;

	/**
	 * User's email address (Value Object).
	 *
	 * @var Email
	 */
	private Email $email;

	/**
	 * User's password (Value Object), or null for passwordless accounts.
	 *
	 * @var Password|null
	 */
	private ?Password $password = null;

	/**
	 * Whether the user account is active.
	 *
	 * @var bool
	 */
	private bool $is_active = true;

	/**
	 * Email verification timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $email_verified_at = null;

	/**
	 * Creation timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $created_at = null;

	/**
	 * Update timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $updated_at = null;

	/**
	 * Soft delete timestamp.
	 *
	 * @var DateTime|null
	 */
	private ?DateTime $deleted_at = null;

	/**
	 * Primary role slug.
	 *
	 * @var string|null
	 */
	private ?string $role = null;

	/**
	 * All assigned role slugs.
	 *
	 * @var array<string>
	 */
	private array $roles = [];

	/**
	 * Create a user domain entity.
	 *
	 * @param string $name User's name
	 * @param Email $email User's email (Value Object)
	 * @param Password|string|null $password Plain text password, Password Value Object, or null for passwordless accounts
	 * @param int|null $id User ID
	 * @param bool $is_active Active status
	 * @param DateTime|null $created_at Creation timestamp
	 * @param DateTime|null $updated_at Update timestamp
	 * @param DateTime|null $deleted_at Deletion timestamp
	 * @param string|null $role Primary role slug
	 * @param array<string> $roles All assigned role slugs
	 * @param DateTime|null $email_verified_at Email verification timestamp
	 * @return self
	 */
	public static function create(
		string $name,
		Email $email,
		Password|string|null $password,
		?int $id = null,
		bool $is_active = true,
		?DateTime $created_at = null,
		?DateTime $updated_at = null,
		?DateTime $deleted_at = null,
		?string $role = null,
		array $roles = [],
		?DateTime $email_verified_at = null
	): self
	{
		$user = new self();
		$user->id = $id;
		$user->name = $name;
		$user->email = $email;
		if ($password === null) {
			$user->password = null;
		} elseif ($password instanceof Password) {
			$user->password = $password;
		} else {
			$user->password = new Password($password);
		}
		$user->is_active = $is_active;
		$user->created_at = $created_at ?? new DateTime();
		$user->updated_at = $updated_at ?? ($id === null ? new DateTime() : null);
		$user->deleted_at = $deleted_at;
		$user->email_verified_at = $email_verified_at;

		$normalized_roles = array_values(array_unique(array_filter(array_map('strval', $roles))));
		if (empty($normalized_roles) && $role !== null && $role !== '') {
			$normalized_roles = [$role];
		}

		$user->roles = $normalized_roles;
		$user->role = $role ?? ($normalized_roles[0] ?? null);

		return $user;
	}

	/**
	 * Get the primary role slug.
	 *
	 * @return string|null
	 */
	public function get_role(): ?string
	{
		return $this->role;
	}

	/**
	 * Set the primary role slug.
	 *
	 * @param string|null $role
	 * @return void
	 */
	public function set_role(?string $role): void
	{
		$this->role = $role;
		if ($role !== null && $role !== '' && !in_array($role, $this->roles, true)) {
			$this->roles[] = $role;
		}
	}

	/**
	 * Get all assigned role slugs.
	 *
	 * @return array<string>
	 */
	public function get_roles(): array
	{
		return $this->roles;
	}

	/**
	 * Set all assigned role slugs.
	 *
	 * @param array<string> $roles
	 * @return void
	 */
	public function set_roles(array $roles): void
	{
		$normalized_roles = array_values(array_unique(array_filter(array_map('strval', $roles))));
		$this->roles = $normalized_roles;

		if ($this->role === null || !in_array($this->role, $this->roles, true)) {
			$this->role = $this->roles[0] ?? null;
		}
	}

	/**
	 * Check whether the user has more than one assigned role.
	 *
	 * @return bool
	 */
	public function has_multiple_roles(): bool
	{
		return count($this->roles) > 1;
	}

	/**
	 * Check whether the user has a specific role slug assigned.
	 *
	 * @param string $role_slug Role slug
	 * @return bool
	 */
	public function has_role(string $role_slug): bool
	{
		return in_array($role_slug, $this->roles, true);
	}

	/**
	 * Get the user ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get the user name.
	 *
	 * @return string
	 */
	public function get_name(): string
	{
		return $this->name;
	}

	/**
	 * Set the user name.
	 *
	 * @param string $name
	 * @return void
	 */
	public function set_name(string $name): void
	{
		$this->name = $name;
	}

	/**
	 * Get the user email.
	 *
	 * @return Email
	 */
	public function get_email(): Email
	{
		return $this->email;
	}

	/**
	 * Set the user email.
	 *
	 * @param Email $email
	 * @return void
	 */
	public function set_email(Email $email): void
	{
		$this->email = $email;
	}

	/**
	 * Get the password Value Object, if configured.
	 *
	 * @return Password|null
	 */
	public function get_password(): ?Password
	{
		return $this->password;
	}

	/**
	 * Check whether the user has a local password configured.
	 *
	 * @return bool
	 */
	public function has_password(): bool
	{
		return $this->password !== null;
	}

	/**
	 * Check if the user is active.
	 *
	 * @return bool
	 */
	public function is_active(): bool
	{
		return $this->is_active;
	}

	/**
	 * Activate the user.
	 *
	 * @return void
	 */
	public function activate(): void
	{
		$this->is_active = true;
	}

	/**
	 * Inactivate the user
	 *
	 * @return void
	 */
	public function inactivate(): void
	{
		$this->is_active = false;
	}

	/**
	 * Get the creation timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	/**
	 * Get the update timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_updated_at(): ?DateTime
	{
		return $this->updated_at;
	}

	/**
	 * Get the soft delete timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_deleted_at(): ?DateTime
	{
		return $this->deleted_at;
	}

	/**
	 * Change the user password.
	 *
	 * @param Password|string $new_password Plain text password or Password Value Object
	 * @return void
	 */
	public function change_password(Password|string $new_password): void
	{
		$this->password = $new_password instanceof Password ? $new_password : new Password($new_password);
	}

	/**
	 * Check if the user is soft-deleted.
	 *
	 * @return bool
	 */
	public function is_deleted(): bool
	{
		return $this->deleted_at !== null;
	}

	/**
	 * Soft delete the user by setting the deleted_at timestamp.
	 *
	 * @return void
	 */
	public function delete(): void
	{
		$this->deleted_at = new DateTime();
	}

	/**
	 * Restore a soft-deleted user.
	 *
	 * @return void
	 */
	public function restore(): void
	{
		$this->deleted_at = null;
	}

	/**
	 * Get email verification timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_email_verified_at(): ?DateTime
	{
		return $this->email_verified_at;
	}

	/**
	 * Check whether the user's email address has been verified.
	 *
	 * @return bool
	 */
	public function is_email_verified(): bool
	{
		return $this->email_verified_at !== null;
	}

	/**
	 * Mark the user's email address as verified.
	 *
	 * @param DateTime|null $verified_at Verification timestamp (defaults to now)
	 * @return void
	 */
	public function mark_email_verified(?DateTime $verified_at = null): void
	{
		$this->email_verified_at = $verified_at ?? new DateTime();
	}
}
