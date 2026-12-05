<?php

namespace app\usecases\notification;

use app\domain\notification\Announcement;
use app\domain\notification\AnnouncementRecipient;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;

/**
 * Use case for listing announcements delivered to a specific authenticated user's inbox.
 */
class ListUserInboxAnnouncementsUseCase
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
	 * List announcements in the recipient's inbox ordered from newest to oldest.
	 *
	 * @param int $recipient_user_id Authenticated recipient user ID
	 * @param int $start Offset
	 * @param int $length Page size
	 * @param bool|null $only_unread True for unread only, false for read only, null for all
	 * @return array{data: array<int, array{announcement: Announcement, recipient: AnnouncementRecipient, is_read: bool}>, total: int}
	 */
	public function execute(
		int $recipient_user_id,
		int $start = 0,
		int $length = 20,
		?bool $only_unread = null
	): array
	{
		return $this->announcement_repository->find_inbox_by_user(
			$recipient_user_id,
			max(0, $start),
			max(1, $length),
			$only_unread
		);
	}
}
