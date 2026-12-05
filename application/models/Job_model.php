<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\queue\Job;
use app\domain\queue\repositories\JobRepositoryInterface;
use app\models\dtos\JobDto;
use app\models\mappers\JobMapper;

/**
 * Job model implementing JobRepositoryInterface using MySQL 8.0 FOR UPDATE SKIP LOCKED.
 */
class Job_model extends MY_Model implements JobRepositoryInterface
{
	protected string $table = 'jobs';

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
	public function enqueue(Job $job): int
	{
		$data = JobMapper::to_database_create($job);
		return (int) $this->insert($data);
	}

	/**
	 * {@inheritDoc}
	 */
	public function claim_next(array $queues, int $reserve_timeout_seconds = 300): ?Job
	{
		if (empty($queues)) {
			return null;
		}

		$now_datetime = new DateTime();
		$now = $now_datetime->format('Y-m-d H:i:s');
		$stale_datetime = (clone $now_datetime)->modify('-' . max(1, $reserve_timeout_seconds) . ' seconds');
		$stale_threshold = $stale_datetime->format('Y-m-d H:i:s');

		$this->db->trans_begin();

		try {
			$selected_row = null;

			foreach ($queues as $queue) {
				$queue_name = (string) $queue;
				$sql = "SELECT * FROM `{$this->table}`
					WHERE `queue` = ?
					  AND (`reserved_at` IS NULL OR `reserved_at` < ?)
					  AND `available_at` <= ?
					ORDER BY `id` ASC
					LIMIT 1
					FOR UPDATE SKIP LOCKED";

				$query = $this->db->query($sql, [$queue_name, $stale_threshold, $now]);
				$row = $query ? $query->row_array() : null;

				if (!empty($row)) {
					$selected_row = $row;
					break;
				}
			}

			if ($selected_row === null) {
				$this->db->trans_commit();
				return null;
			}

			$new_attempts = (int) $selected_row['attempts'] + 1;
			$this->db->query(
				"UPDATE `{$this->table}` SET `reserved_at` = ?, `attempts` = ? WHERE `id` = ?",
				[$now, $new_attempts, (int) $selected_row['id']]
			);

			if ($this->db->trans_status() === FALSE) {
				$this->db->trans_rollback();
				return null;
			}

			$this->db->trans_commit();

			$selected_row['reserved_at'] = $now;
			$selected_row['attempts'] = $new_attempts;

			return JobMapper::to_entity(new JobDto($selected_row));
		} catch (\Throwable $throwable) {
			$this->db->trans_rollback();
			throw $throwable;
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_by_id(int $job_id): void
	{
		$this->destroy(['id' => $job_id]);
	}

	/**
	 * {@inheritDoc}
	 */
	public function release_for_retry(int $job_id, DateTime $available_at, string $error_message): void
	{
		$this->update([
			'reserved_at' => null,
			'available_at' => $available_at->format('Y-m-d H:i:s'),
			'last_error' => $error_message,
		], ['id' => $job_id]);
	}

	/**
	 * Ensure the MySQL connection is healthy and reset query logs to prevent memory growth in worker loops.
	 *
	 * @return void
	 */
	public function reconnect_connection(): void
	{
		$this->db->save_queries = false;
		$this->db->queries = [];
		$this->db->query_times = [];

		try {
			if (!is_object($this->db->conn_id) || $this->db->simple_query('SELECT 1') === false) {
				$this->db->close();
				$this->db->initialize();
			}
		} catch (\Throwable $throwable) {
			$this->db->close();
			$this->db->initialize();
		}
	}
}
