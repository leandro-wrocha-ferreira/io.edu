<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\identity\PasswordResetToken;
use app\domain\identity\repositories\PasswordResetTokenRepositoryInterface;
use app\models\dtos\PasswordResetTokenDatabase;
use app\models\mappers\PasswordResetTokenMapper;

/**
 * Model implementing PasswordResetTokenRepositoryInterface over password_reset_tokens.
 */
class Password_reset_token_model extends MY_Model implements PasswordResetTokenRepositoryInterface
{
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'password_reset_tokens';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Persist a new password reset token.
	 *
	 * @param PasswordResetToken $token Password reset token entity
	 * @return PasswordResetToken
	 */
	public function create(PasswordResetToken $token): PasswordResetToken
	{
		$data = PasswordResetTokenMapper::to_database_create($token);
		$insert_id = (int) $this->insert($data);

		$row = $this->db->where($this->primary_key, $insert_id)
			->get($this->table)
			->row_array();

		return PasswordResetTokenMapper::to_entity(new PasswordResetTokenDatabase($row));
	}

	/**
	 * Find a password reset token by its SHA-256 hash.
	 *
	 * @param string $token_hash SHA-256 token hash
	 * @return PasswordResetToken|null
	 */
	public function find_by_token_hash(string $token_hash): ?PasswordResetToken
	{
		$row = $this->db->where('token_hash', $token_hash)
			->get($this->table)
			->row_array();

		if ($row === null) {
			return null;
		}

		return PasswordResetTokenMapper::to_entity(new PasswordResetTokenDatabase($row));
	}

	/**
	 * Mark a password reset token as used.
	 *
	 * @param PasswordResetToken $token Password reset token entity
	 * @return void
	 */
	public function mark_as_used(PasswordResetToken $token): void
	{
		if ($token->get_id() === null) {
			return;
		}

		$used_at = $token->get_used_at() ?? new DateTime();

		$this->update([
			'used_at' => $used_at->format('Y-m-d H:i:s'),
		], [$this->primary_key => $token->get_id()]);
	}

	/**
	 * Invalidate all pending (unused) password reset tokens for a user.
	 *
	 * @param int $user_id User ID
	 * @param DateTime|null $used_at Invalidation timestamp (defaults to now)
	 * @return void
	 */
	public function invalidate_pending_by_user_id(int $user_id, ?DateTime $used_at = null): void
	{
		$timestamp = ($used_at ?? new DateTime())->format('Y-m-d H:i:s');

		$this->db->where('user_id', $user_id)
			->where('used_at IS NULL', null, false)
			->update($this->table, [
				'used_at' => $timestamp,
			]);
	}
}
