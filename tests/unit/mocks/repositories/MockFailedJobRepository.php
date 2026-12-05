<?php

namespace tests\unit\mocks\repositories;

use app\domain\queue\FailedJob;
use app\domain\queue\repositories\FailedJobRepositoryInterface;
use app\models\dtos\FailedJobDto;
use app\models\mappers\FailedJobMapper;

/**
 * Shared in-memory mock repository for FailedJob dead-letter tests.
 */
class MockFailedJobRepository implements FailedJobRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;

	/**
	 * {@inheritDoc}
	 */
	public function save(FailedJob $failed_job): int
	{
		$id = $this->auto_increment++;
		$data = FailedJobMapper::to_database_create($failed_job);
		$data['id'] = $id;
		$data['created_at'] = $failed_job->get_created_at()->format('Y-m-d H:i:s');
		$this->rows[$id] = $data;

		return $id;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?FailedJob
	{
		if (!isset($this->rows[$id])) {
			return null;
		}

		return FailedJobMapper::to_entity(new FailedJobDto($this->rows[$id]));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all(int $limit = 50): array
	{
		$sorted = array_values($this->rows);
		usort($sorted, static function (array $first, array $second): int {
			$cmp = strcmp((string) $second['failed_at'], (string) $first['failed_at']);
			if ($cmp !== 0) {
				return $cmp;
			}

			return (int) $second['id'] <=> (int) $first['id'];
		});

		$sliced = array_slice($sorted, 0, max(1, $limit));

		return FailedJobMapper::to_entities($sliced);
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete_by_id(int $id): void
	{
		unset($this->rows[$id]);
	}
}
