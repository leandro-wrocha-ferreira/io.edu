<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw course_classes record.
 */
final class CourseClassDatabase
{
	public int $id;
	public int $course_id;
	public ?string $course_title;
	public string $name;
	public ?string $description;
	public string $status;
	public string $enrollment_limit_type;
	public ?int $max_students;
	public ?DateTime $enrollment_starts_at;
	public ?DateTime $enrollment_ends_at;
	public ?DateTime $starts_at;
	public ?DateTime $ends_at;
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
		$this->course_id = (int) $data['course_id'];
		$this->course_title = !empty($data['course_title']) ? (string) $data['course_title'] : null;
		$this->name = (string) $data['name'];
		$this->description = isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null;
		$this->status = !empty($data['status']) ? (string) $data['status'] : 'draft';
		$this->enrollment_limit_type = !empty($data['enrollment_limit_type']) ? (string) $data['enrollment_limit_type'] : 'unlimited';
		$this->max_students = isset($data['max_students']) && $data['max_students'] !== '' ? (int) $data['max_students'] : null;
		$this->enrollment_starts_at = !empty($data['enrollment_starts_at']) ? new DateTime((string) $data['enrollment_starts_at']) : null;
		$this->enrollment_ends_at = !empty($data['enrollment_ends_at']) ? new DateTime((string) $data['enrollment_ends_at']) : null;
		$this->starts_at = !empty($data['starts_at']) ? new DateTime((string) $data['starts_at']) : null;
		$this->ends_at = !empty($data['ends_at']) ? new DateTime((string) $data['ends_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
	}
}
