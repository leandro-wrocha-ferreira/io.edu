<?php

namespace app\domain\notification\repositories;

use app\domain\notification\Announcement;
use app\domain\notification\AnnouncementRecipient;

/**
 * Repository interface for Announcement and AnnouncementRecipient persistence.
 */
interface AnnouncementRepositoryInterface
{
	/**
	 * Find an active (non-deleted) announcement by ID.
	 *
	 * @param int $id Announcement ID
	 * @return Announcement|null
	 */
	public function find_by_id(int $id): ?Announcement;

	/**
	 * Create a new announcement record.
	 *
	 * @param Announcement $announcement Announcement entity
	 * @return Announcement Persisted announcement entity
	 */
	public function create(Announcement $announcement): Announcement;

	/**
	 * Soft delete an announcement record.
	 *
	 * @param Announcement $announcement Announcement entity
	 * @return Announcement Deleted announcement entity
	 */
	public function delete(Announcement $announcement): Announcement;

	/**
	 * Create individual recipient delivery records in batch with read_at = NULL.
	 *
	 * @param int $announcement_id Parent announcement ID
	 * @param array<int> $recipient_user_ids Deduplicated user IDs
	 * @return void
	 */
	public function create_recipients_batch(int $announcement_id, array $recipient_user_ids): void;

	/**
	 * Find sent announcements with server-side pagination, search, target filter, and read counts.
	 *
	 * @param int $start Offset
	 * @param int $length Page size
	 * @param string $search Global search term
	 * @param string $order_col Column name to order by
	 * @param string $order_dir ASC or DESC
	 * @param string|null $target_type Optional target type filter
	 * @return array{data: array<int, array{announcement: Announcement, total_recipients: int, read_count: int}>, recordsTotal: int, recordsFiltered: int}
	 */
	public function find_paginated(
		int $start,
		int $length,
		string $search,
		string $order_col,
		string $order_dir,
		?string $target_type = null
	): array;

	/**
	 * Count all non-deleted announcements.
	 *
	 * @return int
	 */
	public function count_all(): int;

	/**
	 * Find all recipients and their individual read status for an announcement.
	 *
	 * @param int $announcement_id Announcement ID
	 * @return array<AnnouncementRecipient>
	 */
	public function find_recipients_status_by_announcement(int $announcement_id): array;

	/**
	 * Find an individual recipient delivery record for an announcement and user.
	 *
	 * @param int $announcement_id Announcement ID
	 * @param int $recipient_user_id Recipient user ID
	 * @return AnnouncementRecipient|null
	 */
	public function find_recipient_record(int $announcement_id, int $recipient_user_id): ?AnnouncementRecipient;

	/**
	 * Persist changes to an individual AnnouncementRecipient record (e.g. read_at).
	 *
	 * @param AnnouncementRecipient $recipient Recipient entity
	 * @return AnnouncementRecipient
	 */
	public function save_recipient(AnnouncementRecipient $recipient): AnnouncementRecipient;

	/**
	 * Find inbox announcements belonging to a specific recipient user.
	 *
	 * @param int $recipient_user_id Recipient user ID
	 * @param int $start Offset
	 * @param int $length Page size
	 * @param bool|null $only_unread True for unread only, false for read only, null for all
	 * @return array{data: array<int, array{announcement: Announcement, recipient: AnnouncementRecipient, is_read: bool}>, total: int}
	 */
	public function find_inbox_by_user(
		int $recipient_user_id,
		int $start,
		int $length,
		?bool $only_unread = null
	): array;

	/**
	 * Count unread, non-deleted announcements for a recipient user.
	 *
	 * @param int $recipient_user_id Recipient user ID
	 * @return int
	 */
	public function count_unread_by_user(int $recipient_user_id): int;
}
