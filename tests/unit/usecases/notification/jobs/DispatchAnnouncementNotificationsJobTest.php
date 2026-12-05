<?php

namespace tests\unit\usecases\notification\jobs;

use app\domain\exceptions\ValidationException;
use app\domain\notification\Announcement;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\domain\queue\value_objects\JobPayload;
use app\usecases\notification\jobs\DispatchAnnouncementNotificationsJob;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Stringable;
use tests\unit\mocks\repositories\MockAnnouncementRepository;

/**
 * Unit tests for DispatchAnnouncementNotificationsJob.
 */
class DispatchAnnouncementNotificationsJobTest extends TestCase
{
	private MockAnnouncementRepository $announcement_repository;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->announcement_repository = new MockAnnouncementRepository();
	}

	/**
	 * Test handling a valid announcement payload logs delivery hook without errors.
	 *
	 * @return void
	 */
	public function test_handle_logs_delivery_for_existing_announcement(): void
	{
		$announcement = $this->announcement_repository->create(Announcement::create(
			1,
			'Aviso Assíncrono',
			'Conteúdo do aviso',
			AnnouncementPriority::NORMAL,
			TargetType::ALL_STUDENTS
		));

		$captured_logs = [];
		$logger = new class ($captured_logs) extends AbstractLogger
		{
			/** @var array<int, array<string, mixed>> */
			private array $logs;

			/**
			 * Constructor.
			 *
			 * @param array<int, array<string, mixed>> $logs
			 */
			public function __construct(array &$logs)
			{
				$this->logs = &$logs;
			}

			/**
			 * Capture log entry.
			 *
			 * @param mixed $level
			 * @param string|Stringable $message
			 * @param array<string, mixed> $context
			 * @return void
			 */
			public function log($level, string|Stringable $message, array $context = []): void
			{
				$this->logs[] = [
					'level' => (string) $level,
					'message' => (string) $message,
					'context' => $context,
				];
			}
		};

		$job = new DispatchAnnouncementNotificationsJob($this->announcement_repository, $logger);
		$job->handle(new JobPayload([
			'announcement_id' => (int) $announcement->get_id(),
			'recipient_count' => 3,
		]));

		$this->assertCount(1, $captured_logs);
		$this->assertSame('info', $captured_logs[0]['level']);
		$this->assertSame((int) $announcement->get_id(), $captured_logs[0]['context']['announcement_id']);
	}

	/**
	 * Test invalid announcement_id in payload throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_payload_throws_validation_exception(): void
	{
		$logger = new class extends AbstractLogger
		{
			/**
			 * Ignore log entry.
			 *
			 * @param mixed $level
			 * @param string|Stringable $message
			 * @param array<string, mixed> $context
			 * @return void
			 */
			public function log($level, string|Stringable $message, array $context = []): void
			{
			}
		};

		$job = new DispatchAnnouncementNotificationsJob($this->announcement_repository, $logger);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid job payload');

		$job->handle(new JobPayload(['announcement_id' => 0]));
	}
}
