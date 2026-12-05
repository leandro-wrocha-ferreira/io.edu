<?php

namespace app\models\mappers;

use app\domain\queue\FailedJob;
use app\models\dtos\FailedJobDto;

/**
 * Mapper for converting between FailedJobDto and FailedJob domain entities.
 */
class FailedJobMapper
{
	/**
	 * Convert a FailedJobDto into a FailedJob domain entity.
	 *
	 * @param FailedJobDto|null $row Raw database DTO
	 * @return FailedJob|null
	 */
	public static function to_entity(?FailedJobDto $row): ?FailedJob
	{
		if ($row === null) {
			return null;
		}

		return FailedJob::create(
			$row->queue,
			$row->job_class,
			$row->payload,
			$row->attempts,
			$row->exception,
			$row->original_job_id,
			$row->failed_at,
			$row->id,
			$row->created_at
		);
	}

	/**
	 * Convert a list of raw database rows into FailedJob domain entities.
	 *
	 * @param array<int, array<string, mixed>> $rows Raw database rows
	 * @return array<int, FailedJob>
	 */
	public static function to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entity = self::to_entity(new FailedJobDto($row));
			if ($entity !== null) {
				$entities[] = $entity;
			}
		}

		return $entities;
	}

	/**
	 * Map a FailedJob entity to a database payload array for insertion.
	 *
	 * @param FailedJob $failed_job FailedJob domain entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(FailedJob $failed_job): array
	{
		return [
			'original_job_id' => $failed_job->get_original_job_id(),
			'queue' => (string) $failed_job->get_queue(),
			'job_class' => $failed_job->get_job_class(),
			'payload' => (string) $failed_job->get_payload(),
			'attempts' => $failed_job->get_attempts(),
			'exception' => $failed_job->get_exception(),
			'failed_at' => $failed_job->get_failed_at()->format('Y-m-d H:i:s'),
		];
	}
}
