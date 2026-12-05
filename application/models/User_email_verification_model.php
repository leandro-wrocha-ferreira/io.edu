<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\identity\EmailVerificationToken;
use app\domain\identity\repositories\EmailVerificationRepositoryInterface;
use app\models\dtos\EmailVerificationDatabase;
use app\models\mappers\EmailVerificationMapper;

/**
 * Model implementing EmailVerificationRepositoryInterface over user_email_verifications.
 */
class User_email_verification_model extends MY_Model implements EmailVerificationRepositoryInterface
{
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'user_email_verifications';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Persist a new email verification token.
	 *
	 * @param EmailVerificationToken $token Token entity
	 * @return EmailVerificationToken
	 */
	public function create(EmailVerificationToken $token): EmailVerificationToken
	{
		$data = EmailVerificationMapper::to_database_create($token);
		$insert_id = (int) $this->insert($data);

		$row = $this->db->where($this->primary_key, $insert_id)
			->get($this->table)
			->row_array();

		return EmailVerificationMapper::to_entity(new EmailVerificationDatabase($row));
	}

	/**
	 * Find a verification token by its SHA-256 hash.
	 *
	 * @param string $token_hash SHA-256 token hash
	 * @return EmailVerificationToken|null
	 */
	public function find_by_token_hash(string $token_hash): ?EmailVerificationToken
	{
		$row = $this->db->where('token_hash', $token_hash)
			->get($this->table)
			->row_array();

		if ($row === null) {
			return null;
		}

		return EmailVerificationMapper::to_entity(new EmailVerificationDatabase($row));
	}

	/**
	 * Find the latest pending (unused) verification token for a user.
	 *
	 * @param int $user_id User ID
	 * @return EmailVerificationToken|null
	 */
	public function find_latest_pending_by_user_id(int $user_id): ?EmailVerificationToken
	{
		$row = $this->db->where('user_id', $user_id)
			->where('used_at IS NULL', null, false)
			->order_by('id', 'DESC')
			->limit(1)
			->get($this->table)
			->row_array();

		if ($row === null) {
			return null;
		}

		return EmailVerificationMapper::to_entity(new EmailVerificationDatabase($row));
	}

	/**
	 * Invalidate all pending verification tokens for a user.
	 *
	 * @param int $user_id User ID
	 * @param DateTime $used_at Timestamp when invalidated
	 * @return void
	 */
	public function invalidate_pending_by_user_id(int $user_id, DateTime $used_at): void
	{
		$this->db->where('user_id', $user_id)
			->where('used_at IS NULL', null, false)
			->update($this->table, [
				'used_at' => $used_at->format('Y-m-d H:i:s'),
			]);
	}

	/**
	 * Mark a specific verification token as used.
	 *
	 * @param int $token_id Token ID
	 * @param DateTime $used_at Usage timestamp
	 * @return void
	 */
	public function mark_as_used(int $token_id, DateTime $used_at): void
	{
		$this->update([
			'used_at' => $used_at->format('Y-m-d H:i:s'),
		], [$this->primary_key => $token_id]);
	}
}
