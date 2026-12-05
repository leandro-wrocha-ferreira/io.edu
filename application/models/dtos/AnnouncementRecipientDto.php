<?php

namespace app\models\dtos;

use DateTime;

/**
 * Database DTO representing a raw announcement_recipients table record.
 */
final class AnnouncementRecipientDto
{
	public int $id;
	public int $announcement_id;
	public int $recipient_user_id;
	public ?DateTime $read_at;
	public DateTime $created_at;
	public ?string $recipient_name;
	public ?string $recipient_email;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Raw database row
	 */
	public function __construct(array $data)
	{
		$this->id = (int) $data['id'];
		$this->announcement_id = (int) $data['announcement_id'];
		$this->recipient_user_id = (int) $data['recipient_user_id'];
		$this->read_at = !empty($data['read_at']) ? new DateTime((string) $data['read_at']) : null;
		$this->created_at = !empty($data['created_at']) ? new DateTime((string) $data['created_at']) : new DateTime();
		$this->recipient_name = isset($data['recipient_name']) && $data['recipient_name'] !== ''
			? (string) $data['recipient_name']
			: null;
		$this->recipient_email = isset($data['recipient_email']) && $data['recipient_email'] !== ''
			? (string) $data['recipient_email']
			: null;
	}
}
