<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw enrollment_lesson_progress record.
 */
final class EnrollmentLessonProgressDatabase
{
	public int $id;
	public int $enrollment_id;
	public int $lesson_id;
	public bool $is_completed;
	public ?DateTime $completed_at;
	public int $watched_seconds;
	public ?DateTime $last_accessed_at;
	public DateTime $created_at;
	public ?DateTime $updated_at;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->enrollment_id = (int) $data['enrollment_id'];
		$this->lesson_id = (int) $data['lesson_id'];
		$this->is_completed = !empty($data['is_completed']);
		$this->completed_at = !empty($data['completed_at']) ? new DateTime((string) $data['completed_at']) : null;
		$this->watched_seconds = (int) ($data['watched_seconds'] ?? 0);
		$this->last_accessed_at = !empty($data['last_accessed_at']) ? new DateTime((string) $data['last_accessed_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
