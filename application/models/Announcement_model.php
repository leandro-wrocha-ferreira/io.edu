<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\notification\Announcement;
use app\domain\notification\AnnouncementRecipient;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;
use app\models\dtos\AnnouncementDto;
use app\models\dtos\AnnouncementRecipientDto;
use app\models\mappers\AnnouncementMapper;

/**
 * Announcement model implementing AnnouncementRepositoryInterface.
 *
 * Handles persistence for announcements and individual announcement_recipients
 * read tracking using MY_Model and AnnouncementMapper.
 */
class Announcement_model extends MY_Model implements AnnouncementRepositoryInterface
{
	/**
	 * Primary database table name.
	 *
	 * @var string
	 */
	protected string $table = 'announcements';

	/**
	 * Recipients pivot table name.
	 *
	 * @var string
	 */
	private string $recipients_table = 'announcement_recipients';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Announcement
	{
		$row = $this->db
			->select('announcements.*, users.name AS sender_name, courses.title AS target_course_title, course_classes.name AS target_class_name, roles.name AS target_role_name')
			->from($this->table)
			->join('users', 'users.id = announcements.sender_id', 'left')
			->join('courses', 'courses.id = announcements.target_course_id', 'left')
			->join('course_classes', 'course_classes.id = announcements.target_class_id', 'left')
			->join('roles', 'roles.id = announcements.target_role_id', 'left')
			->where('announcements.id', $id)
			->where('announcements.deleted_at IS NULL', null, false)
			->get()
			->row_array();

		if (!$row) {
			return null;
		}

		return AnnouncementMapper::to_entity(new AnnouncementDto($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function create(Announcement $announcement): Announcement
	{
		$data = AnnouncementMapper::to_database_create($announcement);
		$insert_id = (int) $this->insert($data);

		return $this->find_by_id($insert_id) ?? $announcement;
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete(Announcement $announcement): Announcement
	{
		$announcement->soft_delete();
		$data = AnnouncementMapper::to_database_update($announcement);
		$this->update($data, ['id' => (int) $announcement->get_id()]);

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

		if (empty($unique_ids)) {
			return;
		}

		$batch = [];
		foreach ($unique_ids as $recipient_user_id) {
			$batch[] = [
				'announcement_id' => $announcement_id,
				'recipient_user_id' => $recipient_user_id,
				'read_at' => null,
			];
		}

		$this->insert_many($batch, $this->recipients_table);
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
		$records_total = $this->count_all();
		$records_filtered = $this->_count_paginated($search, $target_type);

		$allowed_columns = ['id', 'title', 'priority', 'target_type', 'created_at'];
		$column = in_array($order_col, $allowed_columns, true) ? 'announcements.' . $order_col : 'announcements.created_at';
		$direction = strtoupper($order_dir) === 'ASC' ? 'ASC' : 'DESC';

		$this->db
			->select('announcements.*, users.name AS sender_name, courses.title AS target_course_title, course_classes.name AS target_class_name, roles.name AS target_role_name')
			->from($this->table)
			->join('users', 'users.id = announcements.sender_id', 'left')
			->join('courses', 'courses.id = announcements.target_course_id', 'left')
			->join('course_classes', 'course_classes.id = announcements.target_class_id', 'left')
			->join('roles', 'roles.id = announcements.target_role_id', 'left')
			->where('announcements.deleted_at IS NULL', null, false);

		$this->_apply_filters($search, $target_type);

		$rows = $this->db
			->order_by($column, $direction)
			->order_by('announcements.id', 'DESC')
			->limit($length, $start)
			->get()
			->result_array();

		if (empty($rows)) {
			return [
				'data' => [],
				'recordsTotal' => $records_total,
				'recordsFiltered' => $records_filtered,
			];
		}

		$announcement_ids = array_map('intval', array_column($rows, 'id'));
		$stats_by_announcement = $this->_fetch_recipient_stats($announcement_ids);

		$items = [];
		foreach ($rows as $row) {
			$announcement = AnnouncementMapper::to_entity(new AnnouncementDto($row));
			$announcement_id = (int) $announcement->get_id();
			$stats = $stats_by_announcement[$announcement_id] ?? ['total_recipients' => 0, 'read_count' => 0];

			$items[] = [
				'announcement' => $announcement,
				'total_recipients' => $stats['total_recipients'],
				'read_count' => $stats['read_count'],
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
		return (int) $this->db
			->from($this->table)
			->where('announcements.deleted_at IS NULL', null, false)
			->count_all_results();
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_recipients_status_by_announcement(int $announcement_id): array
	{
		$rows = $this->db
			->select('announcement_recipients.*, users.name AS recipient_name, users.email AS recipient_email')
			->from($this->recipients_table)
			->join('users', 'users.id = announcement_recipients.recipient_user_id', 'inner')
			->where('announcement_recipients.announcement_id', $announcement_id)
			->order_by('announcement_recipients.read_at IS NULL', 'ASC', false)
			->order_by('announcement_recipients.read_at', 'DESC')
			->order_by('users.name', 'ASC')
			->get()
			->result_array();

		return AnnouncementMapper::recipients_to_entities($rows);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_recipient_record(int $announcement_id, int $recipient_user_id): ?AnnouncementRecipient
	{
		$row = $this->db
			->select('announcement_recipients.*, users.name AS recipient_name, users.email AS recipient_email')
			->from($this->recipients_table)
			->join('users', 'users.id = announcement_recipients.recipient_user_id', 'left')
			->where('announcement_recipients.announcement_id', $announcement_id)
			->where('announcement_recipients.recipient_user_id', $recipient_user_id)
			->get()
			->row_array();

		if (!$row) {
			return null;
		}

		return AnnouncementMapper::recipient_to_entity(new AnnouncementRecipientDto($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save_recipient(AnnouncementRecipient $recipient): AnnouncementRecipient
	{
		$data = AnnouncementMapper::recipient_to_database_update($recipient);
		$this->update($data, ['id' => (int) $recipient->get_id()], $this->recipients_table);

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
		$this->db
			->from($this->recipients_table)
			->join($this->table, 'announcements.id = announcement_recipients.announcement_id', 'inner')
			->where('announcement_recipients.recipient_user_id', $recipient_user_id)
			->where('announcements.deleted_at IS NULL', null, false);

		if ($only_unread === true) {
			$this->db->where('announcement_recipients.read_at IS NULL', null, false);
		} elseif ($only_unread === false) {
			$this->db->where('announcement_recipients.read_at IS NOT NULL', null, false);
		}

		$total = (int) $this->db->count_all_results();

		$this->db
			->select('
				announcements.id,
				announcements.sender_id,
				announcements.title,
				announcements.body,
				announcements.priority,
				announcements.target_type,
				announcements.target_course_id,
				announcements.target_class_id,
				announcements.target_role_id,
				announcements.created_at,
				announcements.updated_at,
				announcements.deleted_at,
				users.name AS sender_name,
				courses.title AS target_course_title,
				course_classes.name AS target_class_name,
				roles.name AS target_role_name,
				announcement_recipients.id AS recipient_record_id,
				announcement_recipients.announcement_id AS recipient_announcement_id,
				announcement_recipients.recipient_user_id AS recipient_user_id,
				announcement_recipients.read_at AS recipient_read_at,
				announcement_recipients.created_at AS recipient_created_at
			')
			->from($this->recipients_table)
			->join($this->table, 'announcements.id = announcement_recipients.announcement_id', 'inner')
			->join('users', 'users.id = announcements.sender_id', 'left')
			->join('courses', 'courses.id = announcements.target_course_id', 'left')
			->join('course_classes', 'course_classes.id = announcements.target_class_id', 'left')
			->join('roles', 'roles.id = announcements.target_role_id', 'left')
			->where('announcement_recipients.recipient_user_id', $recipient_user_id)
			->where('announcements.deleted_at IS NULL', null, false);

		if ($only_unread === true) {
			$this->db->where('announcement_recipients.read_at IS NULL', null, false);
		} elseif ($only_unread === false) {
			$this->db->where('announcement_recipients.read_at IS NOT NULL', null, false);
		}

		$rows = $this->db
			->order_by('announcements.created_at', 'DESC')
			->order_by('announcements.id', 'DESC')
			->limit($length, $start)
			->get()
			->result_array();

		$items = [];
		foreach ($rows as $row) {
			$announcement = AnnouncementMapper::to_entity(new AnnouncementDto($row));
			$recipient = AnnouncementMapper::recipient_to_entity(new AnnouncementRecipientDto([
				'id' => $row['recipient_record_id'],
				'announcement_id' => $row['recipient_announcement_id'],
				'recipient_user_id' => $row['recipient_user_id'],
				'read_at' => $row['recipient_read_at'],
				'created_at' => $row['recipient_created_at'],
			]));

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
		return (int) $this->db
			->from($this->recipients_table)
			->join($this->table, 'announcements.id = announcement_recipients.announcement_id', 'inner')
			->where('announcement_recipients.recipient_user_id', $recipient_user_id)
			->where('announcement_recipients.read_at IS NULL', null, false)
			->where('announcements.deleted_at IS NULL', null, false)
			->count_all_results();
	}

	/**
	 * Count filtered announcements for DataTables pagination.
	 *
	 * @param string $search Global search term
	 * @param string|null $target_type Optional target type filter
	 * @return int
	 */
	private function _count_paginated(string $search, ?string $target_type): int
	{
		$this->db
			->from($this->table)
			->join('users', 'users.id = announcements.sender_id', 'left')
			->where('announcements.deleted_at IS NULL', null, false);

		$this->_apply_filters($search, $target_type);

		return (int) $this->db->count_all_results();
	}

	/**
	 * Apply search and target_type filters to active Query Builder instance.
	 *
	 * @param string $search Search term
	 * @param string|null $target_type Optional target type filter
	 * @return void
	 */
	private function _apply_filters(string $search, ?string $target_type): void
	{
		if ($target_type !== null && $target_type !== '') {
			$this->db->where('announcements.target_type', $target_type);
		}

		if ($search !== '') {
			$this->db->group_start()
				->like('announcements.title', $search)
				->or_like('announcements.body', $search)
				->or_like('users.name', $search)
				->group_end();
		}
	}

	/**
	 * Fetch aggregated recipient counts and read counts grouped by announcement ID.
	 *
	 * @param array<int> $announcement_ids Announcement IDs
	 * @return array<int, array{total_recipients: int, read_count: int}>
	 */
	private function _fetch_recipient_stats(array $announcement_ids): array
	{
		if (empty($announcement_ids)) {
			return [];
		}

		$rows = $this->db
			->select('announcement_id, COUNT(*) AS total_recipients, SUM(CASE WHEN read_at IS NOT NULL THEN 1 ELSE 0 END) AS read_count', false)
			->from($this->recipients_table)
			->where_in('announcement_id', $announcement_ids)
			->group_by('announcement_id')
			->get()
			->result_array();

		$stats = [];
		foreach ($rows as $row) {
			$stats[(int) $row['announcement_id']] = [
				'total_recipients' => (int) ($row['total_recipients'] ?? 0),
				'read_count' => (int) ($row['read_count'] ?? 0),
			];
		}

		return $stats;
	}
}
