<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\certificate\Certificate;
use app\domain\certificate\repositories\CertificateRepositoryInterface;
use app\models\dtos\CertificateDatabase;
use app\models\mappers\CertificateMapper;

/**
 * Certificate model implementing CertificateRepositoryInterface.
 */
class Certificate_model extends MY_Model implements CertificateRepositoryInterface
{
	protected string $table = 'certificates';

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
	public function find_by_id(int $id): ?Certificate
	{
		$row = $this->db
			->where('id', $id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return CertificateMapper::to_entity(new CertificateDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_id(int $enrollment_id): ?Certificate
	{
		$row = $this->db
			->where('enrollment_id', $enrollment_id)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return CertificateMapper::to_entity(new CertificateDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_user_and_course(int $user_id, int $course_id): ?Certificate
	{
		$row = $this->db
			->where('user_id', $user_id)
			->where('course_id', $course_id)
			->where('deleted_at IS NULL', null, false)
			->order_by('id', 'DESC')
			->limit(1)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return CertificateMapper::to_entity(new CertificateDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_validation_code(string $validation_code): ?Certificate
	{
		$normalized = strtoupper(trim($validation_code));
		$row = $this->db
			->where('validation_code', $normalized)
			->where('deleted_at IS NULL', null, false)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return CertificateMapper::to_entity(new CertificateDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_user(int $user_id): array
	{
		$rows = $this->db
			->where('user_id', $user_id)
			->where('deleted_at IS NULL', null, false)
			->order_by('issued_at', 'DESC')
			->order_by('id', 'DESC')
			->get($this->table)
			->result_array();

		return CertificateMapper::to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Certificate $certificate): Certificate
	{
		if ($certificate->get_id() === null) {
			$data = CertificateMapper::to_database_create($certificate);
			$insert_id = (int) $this->insert($data);
			return $this->find_by_id($insert_id) ?? $certificate;
		}

		$data = CertificateMapper::to_database_update($certificate);
		$this->update($data, ['id' => $certificate->get_id()]);
		return $this->find_by_id((int) $certificate->get_id()) ?? $certificate;
	}
}
