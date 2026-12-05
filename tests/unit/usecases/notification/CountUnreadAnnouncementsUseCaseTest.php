<?php

namespace tests\unit\usecases\notification;

use app\domain\notification\Announcement;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\usecases\notification\CountUnreadAnnouncementsUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAnnouncementRepository;

/**
 * Unit tests for CountUnreadAnnouncementsUseCase.
 */
class CountUnreadAnnouncementsUseCaseTest extends TestCase
{
	private MockAnnouncementRepository $announcement_repository;
	private CountUnreadAnnouncementsUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->announcement_repository = new MockAnnouncementRepository();
		$this->use_case = new CountUnreadAnnouncementsUseCase($this->announcement_repository);
	}

	/**
	 * Test unread count excludes read and soft-deleted announcements.
	 *
	 * @return void
	 */
	public function test_count_unread_excludes_read_and_deleted_announcements(): void
	{
		$unread_announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Não Lido',
			'Corpo',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_STUDENTS
		));
		$this->announcement_repository->create_recipients_batch((int) $unread_announcement->get_id(), [50]);

		$read_announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Lido',
			'Corpo',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_STUDENTS
		));
		$this->announcement_repository->create_recipients_batch((int) $read_announcement->get_id(), [50]);
		$read_recipient = $this->announcement_repository->find_recipient_record((int) $read_announcement->get_id(), 50);
		$read_recipient->mark_as_read();
		$this->announcement_repository->save_recipient($read_recipient);

		$deleted_announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Excluído',
			'Corpo',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_STUDENTS
		));
		$this->announcement_repository->create_recipients_batch((int) $deleted_announcement->get_id(), [50]);
		$this->announcement_repository->delete($deleted_announcement);

		$this->assertSame(1, $this->use_case->execute(50));
		$this->assertSame(0, $this->use_case->execute(0));
	}
}
