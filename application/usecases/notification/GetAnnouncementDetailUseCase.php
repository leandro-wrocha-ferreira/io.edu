<?php

namespace app\usecases\notification;

use app\domain\exceptions\NotFoundException;
use app\domain\notification\Announcement;
use app\domain\notification\AnnouncementRecipient;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;

/**
 * Use case for retrieving a sent announcement and its per-recipient read audit trail.
 */
class GetAnnouncementDetailUseCase
{
	private AnnouncementRepositoryInterface $announcement_repository;

	/**
	 * Constructor.
	 *
	 * @param AnnouncementRepositoryInterface $announcement_repository Announcement repository
	 */
	public function __construct(AnnouncementRepositoryInterface $announcement_repository)
	{
		$this->announcement_repository = $announcement_repository;
	}

	/**
	 * Retrieve announcement details and individual recipient delivery/read status.
	 *
	 * @param int $announcement_id Announcement ID
	 * @return array{announcement: Announcement, recipients: array<AnnouncementRecipient>, total_recipients: int, read_count: int}
	 * @throws NotFoundException When announcement does not exist or was deleted
	 */
	public function execute(int $announcement_id): array
	{
		$announcement = $this->announcement_repository->find_by_id($announcement_id);
		if ($announcement === null) {
			throw new NotFoundException("Announcement not found");
		}

		$recipients = $this->announcement_repository->find_recipients_status_by_announcement($announcement_id);
		$read_count = 0;
		foreach ($recipients as $recipient) {
			if ($recipient->is_read()) {
				$read_count++;
			}
		}

		return [
			'announcement' => $announcement,
			'recipients' => $recipients,
			'total_recipients' => count($recipients),
			'read_count' => $read_count,
		];
	}
}
