<?php

namespace app\usecases\notification;

use app\domain\exceptions\NotFoundException;
use app\domain\notification\Announcement;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;

/**
 * Use case for soft-deleting an announcement from the notification board.
 */
class DeleteAnnouncementUseCase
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
	 * Soft delete the specified announcement.
	 *
	 * @param int $announcement_id Announcement ID
	 * @return Announcement
	 * @throws NotFoundException When announcement is not found
	 */
	public function execute(int $announcement_id): Announcement
	{
		$announcement = $this->announcement_repository->find_by_id($announcement_id);
		if ($announcement === null) {
			throw new NotFoundException("Announcement not found");
		}

		return $this->announcement_repository->delete($announcement);
	}
}
