<?php

namespace app\models\mappers;

use app\domain\certificate\Certificate;
use app\domain\certificate\value_objects\ValidationCode;
use app\models\dtos\CertificateDatabase;

/**
 * Mapper for converting between CertificateDatabase DTOs and Certificate entities.
 */
class CertificateMapper
{
	/**
	 * Convert a database DTO into a Certificate domain entity.
	 *
	 * @param CertificateDatabase $row Raw database DTO
	 * @return Certificate
	 */
	public static function to_entity(CertificateDatabase $row): Certificate
	{
		return Certificate::create(
			$row->user_id,
			$row->course_id,
			$row->enrollment_id,
			new ValidationCode($row->validation_code),
			$row->student_name_snapshot,
			$row->course_title_snapshot,
			$row->workload_hours_snapshot,
			$row->institution_name_snapshot,
			$row->completed_at,
			$row->issued_at,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at
		);
	}

	/**
	 * Convert multiple raw database rows into Certificate entities.
	 *
	 * @param array<array<string, mixed>> $rows Raw database rows
	 * @return array<Certificate>
	 */
	public static function to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new CertificateDatabase($row));
		}

		return $entities;
	}

	/**
	 * Map a Certificate entity to database array for insert.
	 *
	 * @param Certificate $certificate Certificate entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(Certificate $certificate): array
	{
		return [
			'user_id' => $certificate->get_user_id(),
			'course_id' => $certificate->get_course_id(),
			'enrollment_id' => $certificate->get_enrollment_id(),
			'validation_code' => (string) $certificate->get_validation_code(),
			'student_name_snapshot' => $certificate->get_student_name_snapshot(),
			'course_title_snapshot' => $certificate->get_course_title_snapshot(),
			'workload_hours_snapshot' => $certificate->get_workload_hours_snapshot(),
			'institution_name_snapshot' => $certificate->get_institution_name_snapshot(),
			'completed_at' => $certificate->get_completed_at()->format('Y-m-d H:i:s'),
			'issued_at' => $certificate->get_issued_at()->format('Y-m-d H:i:s'),
		];
	}

	/**
	 * Map a Certificate entity to database array for update.
	 *
	 * @param Certificate $certificate Certificate entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(Certificate $certificate): array
	{
		$data = self::to_database_create($certificate);
		$data['deleted_at'] = $certificate->get_deleted_at()?->format('Y-m-d H:i:s');

		return $data;
	}
}
