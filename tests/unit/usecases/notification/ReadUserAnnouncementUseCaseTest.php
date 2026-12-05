<?php

namespace tests\unit\usecases\notification;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\notification\Announcement;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\usecases\notification\ReadUserAnnouncementUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAnnouncementRepository;

/**
 * Unit tests for ReadUserAnnouncementUseCase.
 */
class ReadUserAnnouncementUseCaseTest extends TestCase
{
	private MockAnnouncementRepository $announcement_repository;
	private ReadUserAnnouncementUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->announcement_repository = new MockAnnouncementRepository();
		$this->use_case = new ReadUserAnnouncementUseCase($this->announcement_repository);
	}

	/**
	 * Test reading an announcement marks only the current recipient as read while leaving others unread.
	 *
	 * @return void
	 */
	public function test_reading_marks_only_current_user_and_preserves_other_recipients_unread(): void
	{
		$announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Compartilhado',
			'Cada usuário tem leitura independente.',
			AnnouncementPriority::IMPORTANT,
			TargetType::ALL_STUDENTS
		));
		$this->announcement_repository->create_recipients_batch((int) $announcement->get_id(), [10, 20]);

		$result_first_read = $this->use_case->execute((int) $announcement->get_id(), 10);

		$this->assertTrue($result_first_read['recipient']->is_read());
		$first_read_at = $result_first_read['recipient']->get_read_at();
		$this->assertNotNull($first_read_at);

		$recipient_b = $this->announcement_repository->find_recipient_record((int) $announcement->get_id(), 20);
		$this->assertFalse($recipient_b->is_read());
		$this->assertNull($recipient_b->get_read_at());

		// Re-reading by user 10 is idempotent and preserves original read_at timestamp
		$result_second_read = $this->use_case->execute((int) $announcement->get_id(), 10);
		$this->assertSame(
			$first_read_at->format('Y-m-d H:i:s'),
			$result_second_read['recipient']->get_read_at()->format('Y-m-d H:i:s')
		);
	}

	/**
	 * Test non-recipient user receives ForbiddenException.
	 *
	 * @return void
	 */
	public function test_non_recipient_user_throws_forbidden_exception(): void
	{
		$announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Restrito',
			'Apenas para destinatários autorizados.',
			AnnouncementPriority::NORMAL,
			TargetType::SINGLE_STUDENT
		));
		$this->announcement_repository->create_recipients_batch((int) $announcement->get_id(), [10]);

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('You do not have permission to access this announcement');

		$this->use_case->execute((int) $announcement->get_id(), 99);
	}

	/**
	 * Test reading non-existent or deleted announcement throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_non_existent_or_deleted_announcement_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Announcement not found');

		$this->use_case->execute(99999, 10);
	}
}
