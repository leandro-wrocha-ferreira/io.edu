<?php

namespace app\models\mappers;

use app\domain\queue\Job;
use app\models\dtos\JobDto;

/**
 * Mapper for converting between JobDto and Job domain entities.
 */
class JobMapper
{
	/**
	 * Convert a JobDto into a Job domain entity.
	 *
	 * @param JobDto|null $row Raw database DTO
	 * @return Job|null
	 */
	public static function to_entity(?JobDto $row): ?Job
	{
		if ($row === null) {
			return null;
		}

		return Job::create(
			$row->queue,
			$row->job_class,
			$row->payload,
			$row->max_attempts,
			$row->attempts,
			$row->last_error,
			$row->available_at,
			$row->reserved_at,
			$row->id,
			$row->created_at,
			$row->payload_is_valid ? null : $row->raw_payload
		);
	}

	/**
	 * Map a Job entity to a database payload array for insertion.
	 *
	 * @param Job $job Job domain entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(Job $job): array
	{
		return [
			'queue' => (string) $job->get_queue(),
			'job_class' => $job->get_job_class(),
			'payload' => $job->get_raw_payload(),
			'attempts' => $job->get_attempts(),
			'max_attempts' => $job->get_max_attempts(),
			'last_error' => $job->get_last_error(),
			'available_at' => $job->get_available_at()->format('Y-m-d H:i:s'),
			'reserved_at' => $job->get_reserved_at()?->format('Y-m-d H:i:s'),
		];
	}
}
