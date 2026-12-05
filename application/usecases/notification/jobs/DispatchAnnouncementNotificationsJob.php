<?php

namespace app\usecases\notification\jobs;

use app\domain\exceptions\ValidationException;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;
use app\domain\queue\JobHandlerInterface;
use app\domain\queue\value_objects\JobPayload;
use Psr\Log\LoggerInterface;

/**
 * Asynchronous job handler for post-dispatch notification delivery hooks.
 */
class DispatchAnnouncementNotificationsJob implements JobHandlerInterface
{
	private AnnouncementRepositoryInterface $announcement_repository;
	private LoggerInterface $logger;

	/**
	 * Constructor.
	 *
	 * @param AnnouncementRepositoryInterface $announcement_repository Announcement repository
	 * @param LoggerInterface $logger PSR-3 logger
	 */
	public function __construct(
		AnnouncementRepositoryInterface $announcement_repository,
		LoggerInterface $logger
	)
	{
		$this->announcement_repository = $announcement_repository;
		$this->logger = $logger;
	}

	/**
	 * Execute asynchronous notification dispatch hook idempotently.
	 *
	 * @param JobPayload $payload Deserialized job payload containing 'announcement_id'
	 * @return void
	 * @throws ValidationException When announcement_id is missing or invalid
	 */
	public function handle(JobPayload $payload): void
	{
		$announcement_id = $payload->get('announcement_id');
		if (!is_numeric($announcement_id) || (int) $announcement_id <= 0) {
			throw new ValidationException("Invalid job payload");
		}

		$announcement = $this->announcement_repository->find_by_id((int) $announcement_id);
		if ($announcement === null) {
			return;
		}

		$this->logger->info('Announcement notifications dispatched', [
			'announcement_id' => (int) $announcement->get_id(),
			'target_type' => (string) $announcement->get_target_type(),
			'recipient_count' => (int) $payload->get('recipient_count', 0),
		]);
	}
}
