<?php

namespace app\models\mappers;

use app\domain\notification\Announcement;
use app\domain\notification\AnnouncementRecipient;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\models\dtos\AnnouncementDto;
use app\models\dtos\AnnouncementRecipientDto;

/**
 * Mapper for converting between Announcement/AnnouncementRecipient DTOs and domain entities.
 */
class AnnouncementMapper
{
	/**
	 * Convert an AnnouncementDto into an Announcement domain entity.
	 *
	 * @param AnnouncementDto $row Raw database DTO
	 * @return Announcement
	 */
	public static function to_entity(AnnouncementDto $row): Announcement
	{
		return Announcement::create(
			$row->sender_id,
			$row->title,
			$row->body,
			new AnnouncementPriority($row->priority),
			new TargetType($row->target_type),
			$row->target_course_id,
			$row->target_class_id,
			$row->target_role_id,
			$row->id,
			$row->created_at,
			$row->updated_at,
			$row->deleted_at,
			$row->sender_name,
			$row->target_course_title,
			$row->target_class_name,
			$row->target_role_name
		);
	}

	/**
	 * Convert multiple raw database rows into Announcement entities.
	 *
	 * @param array<int, array<string, mixed>> $rows Raw database rows
	 * @return array<Announcement>
	 */
	public static function to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::to_entity(new AnnouncementDto($row));
		}

		return $entities;
	}

	/**
	 * Map an Announcement entity to a database payload array for creation.
	 *
	 * @param Announcement $announcement Announcement entity
	 * @return array<string, mixed>
	 */
	public static function to_database_create(Announcement $announcement): array
	{
		return [
			'sender_id' => $announcement->get_sender_id(),
			'title' => $announcement->get_title(),
			'body' => $announcement->get_body(),
			'priority' => (string) $announcement->get_priority(),
			'target_type' => (string) $announcement->get_target_type(),
			'target_course_id' => $announcement->get_target_course_id(),
			'target_class_id' => $announcement->get_target_class_id(),
			'target_role_id' => $announcement->get_target_role_id(),
		];
	}

	/**
	 * Map an Announcement entity to a database payload array for update/soft delete.
	 *
	 * @param Announcement $announcement Announcement entity
	 * @return array<string, mixed>
	 */
	public static function to_database_update(Announcement $announcement): array
	{
		$data = self::to_database_create($announcement);
		$data['deleted_at'] = $announcement->get_deleted_at()?->format('Y-m-d H:i:s');

		return $data;
	}

	/**
	 * Convert an AnnouncementRecipientDto into an AnnouncementRecipient entity.
	 *
	 * @param AnnouncementRecipientDto $row Raw database DTO
	 * @return AnnouncementRecipient
	 */
	public static function recipient_to_entity(AnnouncementRecipientDto $row): AnnouncementRecipient
	{
		return AnnouncementRecipient::create(
			$row->announcement_id,
			$row->recipient_user_id,
			$row->read_at,
			$row->id,
			$row->created_at,
			$row->recipient_name,
			$row->recipient_email
		);
	}

	/**
	 * Convert multiple raw recipient rows into AnnouncementRecipient entities.
	 *
	 * @param array<int, array<string, mixed>> $rows Raw database rows
	 * @return array<AnnouncementRecipient>
	 */
	public static function recipients_to_entities(array $rows): array
	{
		$entities = [];
		foreach ($rows as $row) {
			$entities[] = self::recipient_to_entity(new AnnouncementRecipientDto($row));
		}

		return $entities;
	}

	/**
	 * Map an AnnouncementRecipient entity to a database payload array for update.
	 *
	 * @param AnnouncementRecipient $recipient Recipient entity
	 * @return array<string, mixed>
	 */
	public static function recipient_to_database_update(AnnouncementRecipient $recipient): array
	{
		return [
			'read_at' => $recipient->get_read_at()?->format('Y-m-d H:i:s'),
		];
	}
}
