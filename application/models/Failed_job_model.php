<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\queue\FailedJob;
use app\domain\queue\repositories\FailedJobRepositoryInterface;
use app\models\dtos\FailedJobDto;
use app\models\mappers\FailedJobMapper;

/**
 * Failed job model implementing FailedJobRepositoryInterface.
 */
class Failed_job_model extends MY_Model implements FailedJobRepositoryInterface
{
	protected string $table = 'failed_jobs';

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
	public function save(FailedJob $failed_job): int
	{
		$data = FailedJobMapper::to_database_create($failed_job);
		return (int) $this->insert($data);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?FailedJob
	{
		$row = parent::find_by_id($id);
		if ($row === null) {
			return null;
		}

		return FailedJobMapper::to_entity(new FailedJobDto($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all(int $limit = 50): array
	{
		$rows = $this->db
			->from($this->table)
			->order_by('failed_at', 'DESC')
			->order_by('id', 'DESC')
			->limit(max(1, $limit))
			->get()
			->result_array();

		return FailedJobMapper::to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_by_id(int $id): void
	{
		$this->destroy(['id' => $id]);
	}
}
