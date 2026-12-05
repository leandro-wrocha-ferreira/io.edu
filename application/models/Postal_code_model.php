<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\address\PostalCode;
use app\domain\address\repositories\PostalCodeRepositoryInterface;
use app\models\dtos\PostalCodeDatabase;
use app\models\mappers\PostalCodeMapper;

/**
 * Postal code model implementing PostalCodeRepositoryInterface.
 */
class Postal_code_model extends MY_Model implements PostalCodeRepositoryInterface
{
	protected string $table = 'postal_codes';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Find postal code by ID.
	 *
	 * @param int $id Record ID
	 * @return PostalCode|null
	 */
	public function find_by_id(int $id): ?PostalCode
	{
		$row = $this->db
			->where('id', $id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return PostalCodeMapper::to_entity(new PostalCodeDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_code(string $postal_code): ?PostalCode
	{
		$digits = preg_replace('/\D+/', '', $postal_code) ?? '';
		if (strlen($digits) !== 8) {
			return null;
		}

		$row = $this->db
			->where('postal_code', $digits)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return PostalCodeMapper::to_entity(new PostalCodeDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(PostalCode $postal_code): PostalCode
	{
		if ($postal_code->get_id() === null) {
			$data = PostalCodeMapper::to_database_create($postal_code);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $postal_code;
		}

		$data = PostalCodeMapper::to_database_update($postal_code);
		$this->update($data, ['id' => $postal_code->get_id()]);
		return $this->find_by_id((int) $postal_code->get_id()) ?? $postal_code;
	}
}
