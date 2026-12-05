<?php

namespace tests\unit\usecases\notification;

use app\domain\exceptions\ValidationException;
use app\domain\notification\Announcement;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\usecases\notification\ListSentAnnouncementsUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockAnnouncementRepository;

/**
 * Unit tests for ListSentAnnouncementsUseCase.
 */
class ListSentAnnouncementsUseCaseTest extends TestCase
{
	private MockAnnouncementRepository $announcement_repository;
	private ListSentAnnouncementsUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->announcement_repository = new MockAnnouncementRepository();
		$this->use_case = new ListSentAnnouncementsUseCase($this->announcement_repository);
	}

	/**
	 * Test paginated listing returns recipient totals, read counts, and supports filtering by target_type.
	 *
	 * @return void
	 */
	public function test_list_sent_announcements_with_filter_and_read_counts(): void
	{
		$first = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Alunos',
			'Mensagem geral',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_STUDENTS
		));
		$this->announcement_repository->create_recipients_batch((int) $first->get_id(), [10, 11, 12]);

		$recipient_ten = $this->announcement_repository->find_recipient_record((int) $first->get_id(), 10);
		$recipient_ten->mark_as_read();
		$this->announcement_repository->save_recipient($recipient_ten);

		$second = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Gestores',
			'Mensagem interna',
			AnnouncementPriority::URGENT,
			TargetType::ADMIN_ROLE,
			null,
			null,
			3
		));
		$this->announcement_repository->create_recipients_batch((int) $second->get_id(), [20]);

		$all_result = $this->use_case->execute(0, 10);
		$this->assertSame(2, $all_result['recordsTotal']);
		$this->assertSame(2, $all_result['recordsFiltered']);

		$filtered_result = $this->use_case->execute(0, 10, 'Alunos', 'created_at', 'DESC', TargetType::ALL_STUDENTS);
		$this->assertSame(2, $filtered_result['recordsTotal']);
		$this->assertSame(1, $filtered_result['recordsFiltered']);
		$this->assertCount(1, $filtered_result['data']);
		$this->assertSame(3, $filtered_result['data'][0]['total_recipients']);
		$this->assertSame(1, $filtered_result['data'][0]['read_count']);
	}

	/**
	 * Test invalid target_type filter throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_target_type_filter_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid announcement target type');

		$this->use_case->execute(0, 10, '', 'created_at', 'DESC', 'invalid_filter');
	}
}
