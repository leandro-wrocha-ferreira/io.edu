<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw certificates record.
 */
final class CertificateDatabase
{
	public int $id;
	public int $user_id;
	public int $course_id;
	public int $enrollment_id;
	public string $validation_code;
	public string $student_name_snapshot;
	public string $course_title_snapshot;
	public ?int $workload_hours_snapshot;
	public string $institution_name_snapshot;
	public DateTime $completed_at;
	public DateTime $issued_at;
	public DateTime $created_at;
	public ?DateTime $updated_at;
	public ?DateTime $deleted_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->user_id = (int) $data['user_id'];
		$this->course_id = (int) $data['course_id'];
		$this->enrollment_id = (int) $data['enrollment_id'];
		$this->validation_code = (string) $data['validation_code'];
		$this->student_name_snapshot = (string) $data['student_name_snapshot'];
		$this->course_title_snapshot = (string) $data['course_title_snapshot'];
		$this->workload_hours_snapshot = isset($data['workload_hours_snapshot']) && $data['workload_hours_snapshot'] !== ''
			? (int) $data['workload_hours_snapshot']
			: null;
		$this->institution_name_snapshot = (string) $data['institution_name_snapshot'];
		$this->completed_at = new DateTime((string) $data['completed_at']);
		$this->issued_at = new DateTime((string) $data['issued_at']);
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
