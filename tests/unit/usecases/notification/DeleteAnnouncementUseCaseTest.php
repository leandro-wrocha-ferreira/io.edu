<?php

namespace tests\unit\usecases\notification;

use app\domain\exceptions\NotFoundException;
use app\domain\notification\Announcement;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\usecases\notification\DeleteAnnouncementUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAnnouncementRepository;

/**
 * Unit tests for DeleteAnnouncementUseCase.
 */
class DeleteAnnouncementUseCaseTest extends TestCase
{
	private MockAnnouncementRepository $announcement_repository;
	private DeleteAnnouncementUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->announcement_repository = new MockAnnouncementRepository();
		$this->use_case = new DeleteAnnouncementUseCase($this->announcement_repository);
	}

	/**
	 * Test soft-deleting an announcement removes it from active listings and unread count.
	 *
	 * @return void
	 */
	public function test_delete_announcement_soft_deletes_and_hides_from_inbox(): void
	{
		$announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Temporário',
			'Será excluído.',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_STUDENTS
		));
		$this->announcement_repository->create_recipients_batch((int) $announcement->get_id(), [10]);
		$this->assertSame(1, $this->announcement_repository->count_unread_by_user(10));

		$deleted = $this->use_case->execute((int) $announcement->get_id());

		$this->assertTrue($deleted->is_deleted());
		$this->assertNull($this->announcement_repository->find_by_id((int) $announcement->get_id()));
		$this->assertSame(0, $this->announcement_repository->count_unread_by_user(10));
	}

	/**
	 * Test deleting non-existent announcement throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_delete_non_existent_announcement_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Announcement not found');

		$this->use_case->execute(99999);
	}
}
