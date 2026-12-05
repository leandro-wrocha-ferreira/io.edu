<?php

namespace tests\unit\domain\notification;

use app\domain\exceptions\ValidationException;
use app\domain\notification\Announcement;
use app\domain\notification\AnnouncementRecipient;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for notification domain entities and value objects.
 */
class AnnouncementTest extends TestCase
{
	/**
	 * Test creating valid Announcement and Value Objects.
	 *
	 * @return void
	 */
	public function test_create_valid_announcement_and_value_objects(): void
	{
		$priority = AnnouncementPriority::urgent();
		$target_type = TargetType::all_students();
		$announcement = Announcement::create(
			1,
			'  Manutenção Programada  ',
			'  O sistema ficará indisponível por 15 minutos.  ',
			$priority,
			$target_type
		);

		$this->assertSame('Manutenção Programada', $announcement->get_title());
		$this->assertSame('O sistema ficará indisponível por 15 minutos.', $announcement->get_body());
		$this->assertTrue($announcement->get_priority()->equals(AnnouncementPriority::urgent()));
		$this->assertTrue($announcement->get_target_type()->equals(TargetType::all_students()));
		$this->assertFalse($announcement->is_deleted());

		$announcement->soft_delete();
		$this->assertTrue($announcement->is_deleted());
		$this->assertNotNull($announcement->get_deleted_at());
	}

	/**
	 * Test invalid target type throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_target_type_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid announcement target type');

		new TargetType('invalid_target');
	}

	/**
	 * Test invalid priority throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_priority_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid announcement priority');

		new AnnouncementPriority('critical');
	}

	/**
	 * Test empty announcement title throws ValidationException.
	 *
	 * @return void
	 */
	public function test_empty_title_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Announcement title cannot be empty');

		Announcement::create(1, '   ', 'Corpo válido', AnnouncementPriority::NORMAL, TargetType::ALL_STUDENTS);
	}

	/**
	 * Test title exceeding 200 characters throws ValidationException.
	 *
	 * @return void
	 */
	public function test_title_exceeding_200_characters_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Announcement title cannot exceed 200 characters');

		Announcement::create(
			1,
			str_repeat('A', 201),
			'Corpo válido',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_STUDENTS
		);
	}

	/**
	 * Test empty announcement body throws ValidationException.
	 *
	 * @return void
	 */
	public function test_empty_body_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Announcement body cannot be empty');

		Announcement::create(1, 'Título válido', '   ', AnnouncementPriority::NORMAL, TargetType::ALL_STUDENTS);
	}

	/**
	 * Test class-scoped target requires course or class ID.
	 *
	 * @return void
	 */
	public function test_class_target_without_course_or_class_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Course or class is required for this target type');

		Announcement::create(
			1,
			'Aviso Turma',
			'Conteúdo',
			AnnouncementPriority::IMPORTANT,
			TargetType::ALL_CLASS_STUDENTS
		);
	}

	/**
	 * Test admin role target requires target_role_id.
	 *
	 * @return void
	 */
	public function test_admin_role_target_without_role_id_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Administrative role is required for this target type');

		Announcement::create(
			1,
			'Aviso Gestores',
			'Conteúdo',
			AnnouncementPriority::NORMAL,
			TargetType::ADMIN_ROLE
		);
	}

	/**
	 * Test AnnouncementRecipient mark_as_read is idempotent and preserves original timestamp.
	 *
	 * @return void
	 */
	public function test_recipient_mark_as_read_is_idempotent(): void
	{
		$recipient = AnnouncementRecipient::create(10, 25);
		$this->assertFalse($recipient->is_read());
		$this->assertNull($recipient->get_read_at());

		$recipient->mark_as_read();
		$this->assertTrue($recipient->is_read());
		$first_read_at = $recipient->get_read_at();
		$this->assertInstanceOf(DateTime::class, $first_read_at);

		$original_timestamp = new DateTime('2026-10-15 10:30:00');
		$already_read = AnnouncementRecipient::create(10, 25, $original_timestamp, 1);
		$already_read->mark_as_read();
		$this->assertSame('2026-10-15 10:30:00', $already_read->get_read_at()->format('Y-m-d H:i:s'));
	}
}
