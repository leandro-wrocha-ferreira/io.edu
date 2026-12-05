<?php

namespace tests\unit\usecases\notification;

use app\domain\notification\Announcement;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\usecases\notification\ListUserInboxAnnouncementsUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAnnouncementRepository;

/**
 * Unit tests for ListUserInboxAnnouncementsUseCase.
 */
class ListUserInboxAnnouncementsUseCaseTest extends TestCase
{
	private MockAnnouncementRepository $announcement_repository;
	private ListUserInboxAnnouncementsUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->announcement_repository = new MockAnnouncementRepository();
		$this->use_case = new ListUserInboxAnnouncementsUseCase($this->announcement_repository);
	}

	/**
	 * Test inbox isolates announcements by user, orders newest first, and filters unread items.
	 *
	 * @return void
	 */
	public function test_list_inbox_isolates_user_orders_newest_first_and_filters_unread(): void
	{
		$older = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Antigo',
			'Primeiro comunicado',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_STUDENTS,
			null,
			null,
			null,
			null,
			new DateTime('2026-11-01 10:00:00')
		));
		$this->announcement_repository->create_recipients_batch((int) $older->get_id(), [100]);
		$older_recipient = $this->announcement_repository->find_recipient_record((int) $older->get_id(), 100);
		$older_recipient->mark_as_read();
		$this->announcement_repository->save_recipient($older_recipient);

		$newer = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Recente',
			'Segundo comunicado',
			AnnouncementPriority::URGENT,
			TargetType::ALL_STUDENTS,
			null,
			null,
			null,
			null,
			new DateTime('2026-11-10 15:00:00')
		));
		$this->announcement_repository->create_recipients_batch((int) $newer->get_id(), [100]);

		$other_user_announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso de Terceiro',
			'Não deve aparecer para user 100',
			AnnouncementPriority::NORMAL,
			TargetType::SINGLE_STUDENT
		));
		$this->announcement_repository->create_recipients_batch((int) $other_user_announcement->get_id(), [200]);

		$all_inbox = $this->use_case->execute(100, 0, 20);
		$this->assertSame(2, $all_inbox['total']);
		$this->assertSame('Aviso Recente', $all_inbox['data'][0]['announcement']->get_title());
		$this->assertFalse($all_inbox['data'][0]['is_read']);
		$this->assertSame('Aviso Antigo', $all_inbox['data'][1]['announcement']->get_title());
		$this->assertTrue($all_inbox['data'][1]['is_read']);

		$unread_only = $this->use_case->execute(100, 0, 20, true);
		$this->assertSame(1, $unread_only['total']);
		$this->assertSame('Aviso Recente', $unread_only['data'][0]['announcement']->get_title());
	}
}
