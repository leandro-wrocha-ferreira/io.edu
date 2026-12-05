<?php

namespace app\models\mappers;

use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\models\dtos\EnrollmentDatabase;

/**
 * Mapper for converting between EnrollmentDatabase DTOs and Enrollment entities.
 */
class EnrollmentMapper
{
	/**
	 * Convert a database DTO into an Enrollment domain entity.
	 *
	 * @param EnrollmentDatabase $row Raw database DTO
	 * @return Enrollment
	 */
	public static function to_entity(EnrollmentDatabase $row): Enrollment
	{
		return Enrollment::create(
			$row->user_id,
			$row->course_id,
			new EnrollmentOrigin($row->origin),
			new EnrollmentStatus($row->status),
			$row->class_id,
			$row->order_id,
			$row->subscription_id,
			$row->starts_at,
			$row->expires_at,
			$row->activated_at,
			$row->suspended_at,
			$row->canceled_at,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at
		);
	}

	/**
	 * Convert multiple database rows into Enrollment entities.
	 *
	 * @param array<array<string, mixed>> $rows Raw database rows
	 * @return array<Enrollment>
	 */
	public static function to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new EnrollmentDatabase($row));
		}

		return $entities;
	}

	/**
	 * Map an Enrollment entity to database array for insert.
	 *
	 * @param Enrollment $enrollment Enrollment entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(Enrollment $enrollment): array
	{
		return [
			'user_id' => $enrollment->get_user_id(),
			'course_id' => $enrollment->get_course_id(),
			'class_id' => $enrollment->get_class_id(),
			'order_id' => $enrollment->get_order_id(),
			'subscription_id' => $enrollment->get_subscription_id(),
			'origin' => (string) $enrollment->get_origin(),
			'status' => (string) $enrollment->get_status(),
			'starts_at' => $enrollment->get_starts_at()?->format('Y-m-d H:i:s'),
			'expires_at' => $enrollment->get_expires_at()?->format('Y-m-d H:i:s'),
			'activated_at' => $enrollment->get_activated_at()?->format('Y-m-d H:i:s'),
			'suspended_at' => $enrollment->get_suspended_at()?->format('Y-m-d H:i:s'),
			'canceled_at' => $enrollment->get_canceled_at()?->format('Y-m-d H:i:s'),
		];
	}

	/**
	 * Map an Enrollment entity to database array for update.
	 *
	 * @param Enrollment $enrollment Enrollment entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(Enrollment $enrollment): array
	{
		$data = self::to_database_create($enrollment);
		$data['deleted_at'] = $enrollment->get_deleted_at()?->format('Y-m-d H:i:s');

		return $data;
	}
}
