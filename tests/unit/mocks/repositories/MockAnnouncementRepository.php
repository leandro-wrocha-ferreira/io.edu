<?php

namespace tests\unit\mocks\repositories;

use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\notification\Announcement;
use app\domain\notification\AnnouncementRecipient;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;
use app\models\dtos\AnnouncementDto;
use app\models\dtos\AnnouncementRecipientDto;
use app\models\mappers\AnnouncementMapper;

/**
 * Shared mock repository for Announcement and AnnouncementRecipient unit tests.
 */
class MockAnnouncementRepository implements AnnouncementRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $announcement_rows = [];

	/** @var array<int, array<string, mixed>> */
	private array $recipient_rows = [];

	private int $announcement_auto_increment = 1;
	private int $recipient_auto_increment = 1;
	private ?UserRepositoryInterface $user_repository;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface|null $user_repository Optional user repository for recipient metadata
	 */
	public function __construct(?UserRepositoryInterface $user_repository = null)
	{
		$this->user_repository = $user_repository;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Announcement
	{
		if (!isset($this->announcement_rows[$id]) || !empty($this->announcement_rows[$id]['deleted_at'])) {
			return null;
		}

		return AnnouncementMapper::to_entity(new AnnouncementDto($this->announcement_rows[$id]));
	}

	/**
	 * {@inheritDoc}
	 */
	public function create(Announcement $announcement): Announcement
	{
		$id = $this->announcement_auto_increment++;
		$data = AnnouncementMapper::to_database_create($announcement);
		$data['id'] = $id;
		$data['created_at'] = $announcement->get_created_at()?->format('Y-m-d H:i:s') ?? date('Y-m-d H:i:s');
		$data['updated_at'] = date('Y-m-d H:i:s');
		$data['deleted_at'] = null;
		$data['sender_name'] = $announcement->get_sender_name() ?? 'Administrador';
		$data['target_course_title'] = $announcement->get_target_course_title();
		$data['target_class_name'] = $announcement->get_target_class_name();
		$data['target_role_name'] = $announcement->get_target_role_name();

		$this->announcement_rows[$id] = $data;

		return $this->find_by_id($id);
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete(Announcement $announcement): Announcement
	{
		$announcement->soft_delete();
		$id = (int) $announcement->get_id();
		if (isset($this->announcement_rows[$id])) {
			$data = AnnouncementMapper::to_database_update($announcement);
			$this->announcement_rows[$id] = array_merge(
				$this->announcement_rows[$id],
				$data,
				['updated_at' => date('Y-m-d H:i:s')]
			);
		}

		return $announcement;
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_recipients_batch(int $announcement_id, array $recipient_user_ids): void
	{
		$unique_ids = array_values(array_unique(array_filter(
			array_map('intval', $recipient_user_ids),
			static fn(int $user_id): bool => $user_id > 0
		)));

		foreach ($unique_ids as $recipient_user_id) {
			$exists = false;
			foreach ($this->recipient_rows as $existing_row) {
				if (
					(int) $existing_row['announcement_id'] === $announcement_id
					&& (int) $existing_row['recipient_user_id'] === $recipient_user_id
				) {
					$exists = true;
					break;
				}
			}

			if ($exists) {
				continue;
			}

			$record_id = $this->recipient_auto_increment++;
			$this->recipient_rows[$record_id] = [
				'id' => $record_id,
				'announcement_id' => $announcement_id,
				'recipient_user_id' => $recipient_user_id,
				'read_at' => null,
				'created_at' => date('Y-m-d H:i:s'),
			];
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_paginated(
		int $start,
		int $length,
		string $search,
		string $order_col,
		string $order_dir,
		?string $target_type = null
	): array
	{
		$active_rows = array_filter(
			$this->announcement_rows,
			static fn(array $row): bool => empty($row['deleted_at'])
		);

		$records_total = count($active_rows);

		$filtered_rows = array_filter($active_rows, static function (array $row) use ($search, $target_type): bool {
			if ($target_type !== null && $target_type !== '' && $row['target_type'] !== $target_type) {
				return false;
			}
			if ($search !== '') {
				$title_match = stripos((string) $row['title'], $search) !== false;
				$body_match = stripos((string) $row['body'], $search) !== false;
				$sender_match = stripos((string) ($row['sender_name'] ?? ''), $search) !== false;
				return $title_match || $body_match || $sender_match;
			}
			return true;
		});

		$records_filtered = count($filtered_rows);
		$filtered_list = array_values($filtered_rows);

		$direction_factor = strtoupper($order_dir) === 'ASC' ? 1 : -1;
		usort($filtered_list, static function (array $first, array $second) use ($order_col, $direction_factor): int {
			$allowed = ['id', 'title', 'priority', 'target_type', 'created_at'];
			$column = in_array($order_col, $allowed, true) ? $order_col : 'created_at';
			$cmp = ($first[$column] ?? '') <=> ($second[$column] ?? '');
			if ($cmp === 0) {
				$cmp = ((int) $first['id']) <=> ((int) $second['id']);
			}
			return $cmp * $direction_factor;
		});

		$sliced = array_slice($filtered_list, $start, $length);
		$items = [];

		foreach ($sliced as $row) {
			$announcement = AnnouncementMapper::to_entity(new AnnouncementDto($row));
			$announcement_id = (int) $announcement->get_id();
			$total_recipients = 0;
			$read_count = 0;

			foreach ($this->recipient_rows as $recipient_row) {
				if ((int) $recipient_row['announcement_id'] === $announcement_id) {
					$total_recipients++;
					if (!empty($recipient_row['read_at'])) {
						$read_count++;
					}
				}
			}

			$items[] = [
				'announcement' => $announcement,
				'total_recipients' => $total_recipients,
				'read_count' => $read_count,
			];
		}

		return [
			'data' => $items,
			'recordsTotal' => $records_total,
			'recordsFiltered' => $records_filtered,
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function count_all(): int
	{
		return count(array_filter(
			$this->announcement_rows,
			static fn(array $row): bool => empty($row['deleted_at'])
		));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_recipients_status_by_announcement(int $announcement_id): array
	{
		$matched = [];
		foreach ($this->recipient_rows as $row) {
			if ((int) $row['announcement_id'] !== $announcement_id) {
				continue;
			}

			$enriched_row = $row;
			if ($this->user_repository !== null) {
				$user = $this->user_repository->find_by_id((int) $row['recipient_user_id']);
				if ($user !== null) {
					$enriched_row['recipient_name'] = $user->get_name();
					$enriched_row['recipient_email'] = (string) $user->get_email();
				}
			}

			$matched[] = $enriched_row;
		}

		return AnnouncementMapper::recipients_to_entities($matched);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_recipient_record(int $announcement_id, int $recipient_user_id): ?AnnouncementRecipient
	{
		foreach ($this->recipient_rows as $row) {
			if (
				(int) $row['announcement_id'] === $announcement_id
				&& (int) $row['recipient_user_id'] === $recipient_user_id
			) {
				return AnnouncementMapper::recipient_to_entity(new AnnouncementRecipientDto($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save_recipient(AnnouncementRecipient $recipient): AnnouncementRecipient
	{
		$record_id = (int) $recipient->get_id();
		if (isset($this->recipient_rows[$record_id])) {
			$data = AnnouncementMapper::recipient_to_database_update($recipient);
			$this->recipient_rows[$record_id] = array_merge($this->recipient_rows[$record_id], $data);
		}

		return $this->find_recipient_record(
			$recipient->get_announcement_id(),
			$recipient->get_recipient_user_id()
		) ?? $recipient;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_inbox_by_user(
		int $recipient_user_id,
		int $start,
		int $length,
		?bool $only_unread = null
	): array
	{
		$matched = [];
		foreach ($this->recipient_rows as $recipient_row) {
			if ((int) $recipient_row['recipient_user_id'] !== $recipient_user_id) {
				continue;
			}

			$announcement_id = (int) $recipient_row['announcement_id'];
			if (!isset($this->announcement_rows[$announcement_id]) || !empty($this->announcement_rows[$announcement_id]['deleted_at'])) {
				continue;
			}

			$is_read = !empty($recipient_row['read_at']);
			if ($only_unread === true && $is_read) {
				continue;
			}
			if ($only_unread === false && !$is_read) {
				continue;
			}

			$matched[] = [
				'announcement_row' => $this->announcement_rows[$announcement_id],
				'recipient_row' => $recipient_row,
			];
		}

		usort($matched, static function (array $first, array $second): int {
			$date_cmp = $second['announcement_row']['created_at'] <=> $first['announcement_row']['created_at'];
			if ($date_cmp !== 0) {
				return $date_cmp;
			}
			return ((int) $second['announcement_row']['id']) <=> ((int) $first['announcement_row']['id']);
		});

		$total = count($matched);
		$sliced = array_slice($matched, $start, $length);
		$items = [];

		foreach ($sliced as $pair) {
			$announcement = AnnouncementMapper::to_entity(new AnnouncementDto($pair['announcement_row']));
			$recipient = AnnouncementMapper::recipient_to_entity(new AnnouncementRecipientDto($pair['recipient_row']));
			$items[] = [
				'announcement' => $announcement,
				'recipient' => $recipient,
				'is_read' => $recipient->is_read(),
			];
		}

		return [
			'data' => $items,
			'total' => $total,
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function count_unread_by_user(int $recipient_user_id): int
	{
		$count = 0;
		foreach ($this->recipient_rows as $recipient_row) {
			if ((int) $recipient_row['recipient_user_id'] !== $recipient_user_id || !empty($recipient_row['read_at'])) {
				continue;
			}

			$announcement_id = (int) $recipient_row['announcement_id'];
			if (!isset($this->announcement_rows[$announcement_id]) || !empty($this->announcement_rows[$announcement_id]['deleted_at'])) {
				continue;
			}

			$count++;
		}

		return $count;
	}
}
