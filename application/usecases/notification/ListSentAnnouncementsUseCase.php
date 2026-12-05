<?php

namespace app\usecases\notification;

use app\domain\notification\Announcement;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;
use app\domain\notification\value_objects\TargetType;

/**
 * Use case for listing sent announcements with server-side pagination and read metrics.
 */
class ListSentAnnouncementsUseCase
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
	 * Execute paginated announcement listing for admin history.
	 *
	 * @param int $start Offset
	 * @param int $length Page size
	 * @param string $search Global search term
	 * @param string $order_col Column name to order by
	 * @param string $order_dir ASC or DESC
	 * @param string|null $target_type Optional target type filter
	 * @return array{data: array<int, array{announcement: Announcement, total_recipients: int, read_count: int}>, recordsTotal: int, recordsFiltered: int}
	 */
	public function execute(
		int $start,
		int $length,
		string $search = '',
		string $order_col = 'created_at',
		string $order_dir = 'DESC',
		?string $target_type = null
	): array
	{
		$validated_target = null;
		if ($target_type !== null && trim($target_type) !== '') {
			$validated_target = (string) new TargetType($target_type);
		}

		return $this->announcement_repository->find_paginated(
			max(0, $start),
			max(1, $length),
			trim($search),
			$order_col,
			$order_dir,
			$validated_target
		);
	}
}
