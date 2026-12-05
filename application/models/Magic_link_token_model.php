<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\identity\MagicLinkToken;
use app\domain\identity\repositories\MagicLinkTokenRepositoryInterface;
use app\models\dtos\MagicLinkTokenDatabase;
use app\models\mappers\MagicLinkTokenMapper;

/**
 * Model implementing MagicLinkTokenRepositoryInterface over magic_link_tokens.
 */
class Magic_link_token_model extends MY_Model implements MagicLinkTokenRepositoryInterface
{
	/**
	 * Table name.
	 *
	 * @var string
	 */
	protected string $table = 'magic_link_tokens';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Find a magic link token by its SHA-256 hash.
	 *
	 * @param string $token_hash SHA-256 token hash
	 * @return MagicLinkToken|null
	 */
	public function find_by_token_hash(string $token_hash): ?MagicLinkToken
	{
		$row = $this->db->where('token_hash', $token_hash)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if ($row === null) {
			return null;
		}

		return MagicLinkTokenMapper::to_entity(new MagicLinkTokenDatabase($row));
	}

	/**
	 * Find the most recently created magic link token for a given email.
	 *
	 * @param string $email User email address
	 * @return MagicLinkToken|null
	 */
	public function find_latest_by_email(string $email): ?MagicLinkToken
	{
		$row = $this->db->where('email', strtolower(trim($email)))
			->where('deleted_at IS NULL', null, false)
			->order_by('created_at', 'DESC')
			->order_by('id', 'DESC')
			->limit(1)
			->get($this->table)
			->row_array();

		if ($row === null) {
			return null;
		}

		return MagicLinkTokenMapper::to_entity(new MagicLinkTokenDatabase($row));
	}

	/**
	 * Invalidate all active (unused) magic link tokens for an email address.
	 *
	 * @param string $email User email address
	 * @param DateTime|null $used_at Invalidation timestamp (defaults to now)
	 * @return void
	 */
	public function invalidate_active_by_email(string $email, ?DateTime $used_at = null): void
	{
		$timestamp = ($used_at ?? new DateTime())->format('Y-m-d H:i:s');

		$this->db->where('email', strtolower(trim($email)))
			->where('used_at IS NULL', null, false)
			->where('deleted_at IS NULL', null, false)
			->update($this->table, [
				'used_at' => $timestamp,
			]);
	}

	/**
	 * Persist (insert or update) a magic link token.
	 *
	 * @param MagicLinkToken $token Magic link token entity
	 * @return MagicLinkToken
	 */
	public function save(MagicLinkToken $token): MagicLinkToken
	{
		if ($token->get_id() === null) {
			$data = MagicLinkTokenMapper::to_database_create($token);
			$insert_id = (int) $this->insert($data);

			$row = $this->db->where($this->primary_key, $insert_id)
				->get($this->table)
				->row_array();

			return MagicLinkTokenMapper::to_entity(new MagicLinkTokenDatabase($row));
		}

		$data = MagicLinkTokenMapper::to_database_update($token);
		$this->update($data, [$this->primary_key => $token->get_id()]);

		$row = $this->db->where($this->primary_key, $token->get_id())
			->get($this->table)
			->row_array();

		return MagicLinkTokenMapper::to_entity(new MagicLinkTokenDatabase($row));
	}
}
