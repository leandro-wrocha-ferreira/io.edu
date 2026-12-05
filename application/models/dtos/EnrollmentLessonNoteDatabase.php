<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw enrollment_lesson_notes record.
 */
final class EnrollmentLessonNoteDatabase
{
	public int $id;
	public int $enrollment_id;
	public int $lesson_id;
	public string $content;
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
		$this->content = (string) ($data['content'] ?? '');
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
	}
}
