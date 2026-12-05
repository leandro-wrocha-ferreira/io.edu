<?php

namespace app\domain\notification;

use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Domain entity representing an individual delivery record on announcement_recipients.
 */
final class AnnouncementRecipient
{
	private ?int $id = null;
	private int $announcement_id;
	private int $recipient_user_id;
	private ?DateTime $read_at = null;
	private ?DateTime $created_at = null;
	private ?string $recipient_name = null;
	private ?string $recipient_email = null;

	/**
	 * Create an AnnouncementRecipient domain entity.
	 *
	 * @param int $announcement_id Parent announcement ID
	 * @param int $recipient_user_id Recipient user ID
	 * @param DateTime|null $read_at Individual read timestamp (null if unread)
	 * @param int|null $id Persisted pivot record ID
	 * @param DateTime|null $created_at Delivery creation timestamp
	 * @param string|null $recipient_name Optional hydrated recipient name
	 * @param string|null $recipient_email Optional hydrated recipient email
	 * @return self
	 * @throws ValidationException When required identifiers are invalid
	 */
	public static function create(
		int $announcement_id,
		int $recipient_user_id,
		?DateTime $read_at = null,
		?int $id = null,
		?DateTime $created_at = null,
		?string $recipient_name = null,
		?string $recipient_email = null
	): self
	{
		if ($announcement_id <= 0 || $recipient_user_id <= 0) {
			throw new ValidationException("Validation failed");
		}

		$recipient = new self();
		$recipient->id = $id;
		$recipient->announcement_id = $announcement_id;
		$recipient->recipient_user_id = $recipient_user_id;
		$recipient->read_at = $read_at;
		$recipient->created_at = $created_at ?? new DateTime();
		$recipient->recipient_name = $recipient_name;
		$recipient->recipient_email = $recipient_email;

		return $recipient;
	}

	/**
	 * Mark this individual recipient record as read if not already read (idempotent).
	 *
	 * @return void
	 */
	public function mark_as_read(): void
	{
		if ($this->read_at === null) {
			$this->read_at = new DateTime();
		}
	}

	/**
	 * Check whether the recipient has read this announcement.
	 *
	 * @return bool
	 */
	public function is_read(): bool
	{
		return $this->read_at !== null;
	}

	/**
	 * Get pivot record ID.
	 *
	 * @return int|null
	 */
	public function get_id(): ?int
	{
		return $this->id;
	}

	/**
	 * Get parent announcement ID.
	 *
	 * @return int
	 */
	public function get_announcement_id(): int
	{
		return $this->announcement_id;
	}

	/**
	 * Get recipient user ID.
	 *
	 * @return int
	 */
	public function get_recipient_user_id(): int
	{
		return $this->recipient_user_id;
	}

	/**
	 * Get individual read timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_read_at(): ?DateTime
	{
		return $this->read_at;
	}

	/**
	 * Get creation timestamp.
	 *
	 * @return DateTime|null
	 */
	public function get_created_at(): ?DateTime
	{
		return $this->created_at;
	}

	/**
	 * Get hydrated recipient name.
	 *
	 * @return string|null
	 */
	public function get_recipient_name(): ?string
	{
		return $this->recipient_name;
	}

	/**
	 * Get hydrated recipient email.
	 *
	 * @return string|null
	 */
	public function get_recipient_email(): ?string
	{
		return $this->recipient_email;
	}
}
