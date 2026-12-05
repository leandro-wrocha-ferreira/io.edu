<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw announcements table record.
 */
final class AnnouncementDto
{
	public int $id;
	public int $sender_id;
	public string $title;
	public string $body;
	public string $priority;
	public string $target_type;
	public ?int $target_course_id;
	public ?int $target_class_id;
	public ?int $target_role_id;
	public DateTime $created_at;
	public ?DateTime $updated_at;
	public ?DateTime $deleted_at;
	public ?string $sender_name;
	public ?string $target_course_title;
	public ?string $target_class_name;
	public ?string $target_role_name;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->sender_id = (int) $data['sender_id'];
		$this->title = (string) $data['title'];
		$this->body = (string) $data['body'];
		$this->priority = (string) $data['priority'];
		$this->target_type = (string) $data['target_type'];
		$this->target_course_id = isset($data['target_course_id']) && $data['target_course_id'] !== ''
			? (int) $data['target_course_id']
			: null;
		$this->target_class_id = isset($data['target_class_id']) && $data['target_class_id'] !== ''
			? (int) $data['target_class_id']
			: null;
		$this->target_role_id = isset($data['target_role_id']) && $data['target_role_id'] !== ''
			? (int) $data['target_role_id']
			: null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->updated_at = !empty($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null;
		$this->deleted_at = !empty($data['deleted_at']) ? new DateTime((string) $data['deleted_at']) : null;
		$this->sender_name = isset($data['sender_name']) && $data['sender_name'] !== ''
			? (string) $data['sender_name']
			: null;
		$this->target_course_title = isset($data['target_course_title']) && $data['target_course_title'] !== ''
			? (string) $data['target_course_title']
			: null;
		$this->target_class_name = isset($data['target_class_name']) && $data['target_class_name'] !== ''
			? (string) $data['target_class_name']
			: null;
		$this->target_role_name = isset($data['target_role_name']) && $data['target_role_name'] !== ''
			? (string) $data['target_role_name']
			: null;
	}
}
