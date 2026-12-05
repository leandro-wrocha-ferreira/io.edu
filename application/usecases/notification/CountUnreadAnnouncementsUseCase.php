<?php

namespace app\usecases\notification;

use app\domain\notification\repositories\AnnouncementRepositoryInterface;

/**
 * Use case for counting unread announcements for the authenticated user.
 */
class CountUnreadAnnouncementsUseCase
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
	 * Count unread, non-deleted announcements addressed to the user.
	 *
	 * @param int $recipient_user_id Authenticated user ID
	 * @return int
	 */
	public function execute(int $recipient_user_id): int
	{
		if ($recipient_user_id <= 0) {
			return 0;
		}

		return $this->announcement_repository->count_unread_by_user($recipient_user_id);
	}
}
