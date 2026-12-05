<?php

namespace app\usecases\notification;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\notification\Announcement;
use app\domain\notification\AnnouncementRecipient;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;

/**
 * Use case for opening or marking an individual announcement as read by its recipient.
 */
class ReadUserAnnouncementUseCase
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
	 * Open an announcement and mark only the authenticated recipient's pivot record as read.
	 *
	 * Idempotent: preserves the original read_at timestamp if already marked as read.
	 *
	 * @param int $announcement_id Announcement ID
	 * @param int $recipient_user_id Authenticated user ID
	 * @return array{announcement: Announcement, recipient: AnnouncementRecipient}
	 * @throws NotFoundException When announcement does not exist or was deleted
	 * @throws ForbiddenException When user is not an eligible recipient of the announcement
	 */
	public function execute(int $announcement_id, int $recipient_user_id): array
	{
		$announcement = $this->announcement_repository->find_by_id($announcement_id);
		if ($announcement === null) {
			throw new NotFoundException("Announcement not found");
		}

		$recipient = $this->announcement_repository->find_recipient_record($announcement_id, $recipient_user_id);
		if ($recipient === null) {
			throw new ForbiddenException("You do not have permission to access this announcement");
		}

		if (!$recipient->is_read()) {
			$recipient->mark_as_read();
			$recipient = $this->announcement_repository->save_recipient($recipient);
		}

		return [
			'announcement' => $announcement,
			'recipient' => $recipient,
		];
	}
}
