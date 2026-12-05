<?php

namespace tests\unit\usecases\notification;

use app\domain\exceptions\NotFoundException;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\Password;
use app\domain\notification\Announcement;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\usecases\notification\GetAnnouncementDetailUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAnnouncementRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for GetAnnouncementDetailUseCase.
 */
class GetAnnouncementDetailUseCaseTest extends TestCase
{
	private MockUserRepository $user_repository;
	private MockAnnouncementRepository $announcement_repository;
	private GetAnnouncementDetailUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->user_repository = new MockUserRepository();
		$this->announcement_repository = new MockAnnouncementRepository($this->user_repository);
		$this->use_case = new GetAnnouncementDetailUseCase($this->announcement_repository);
	}

	/**
	 * Test retrieving announcement detail with individual recipient read status.
	 *
	 * @return void
	 */
	public function test_get_announcement_detail_returns_recipients_and_read_totals(): void
	{
		$student_one = $this->user_repository->save(User::create(
			'Ana Paula',
			new Email('ana@ioedu.com.br'),
			Password::from_hash(password_hash('Secret@123', PASSWORD_BCRYPT))
		));
		$student_two = $this->user_repository->save(User::create(
			'Bruno Silva',
			new Email('bruno@ioedu.com.br'),
			Password::from_hash(password_hash('Secret@123', PASSWORD_BCRYPT))
		));

		$announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Calendário de Provas',
			'Confira as datas atualizadas.',
			AnnouncementPriority::IMPORTANT,
			TargetType::ALL_STUDENTS
		));
		$this->announcement_repository->create_recipients_batch(
			(int) $announcement->get_id(),
			[(int) $student_one->get_id(), (int) $student_two->get_id()]
		);

		$recipient_one = $this->announcement_repository->find_recipient_record(
			(int) $announcement->get_id(),
			(int) $student_one->get_id()
		);
		$recipient_one->mark_as_read();
		$this->announcement_repository->save_recipient($recipient_one);

		$detail = $this->use_case->execute((int) $announcement->get_id());

		$this->assertSame((int) $announcement->get_id(), $detail['announcement']->get_id());
		$this->assertSame(2, $detail['total_recipients']);
		$this->assertSame(1, $detail['read_count']);
		$this->assertCount(2, $detail['recipients']);
		$this->assertSame('Ana Paula', $detail['recipients'][0]->get_recipient_name());
		$this->assertTrue($detail['recipients'][0]->is_read());
		$this->assertFalse($detail['recipients'][1]->is_read());
	}

	/**
	 * Test missing announcement throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_get_non_existent_announcement_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Announcement not found');

		$this->use_case->execute(99999);
	}
}
