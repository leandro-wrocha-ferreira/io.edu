<?php

namespace tests\unit\usecases\queue;

use app\domain\exceptions\ValidationException;
use app\domain\queue\Job;
use app\domain\queue\JobHandlerInterface;
use app\domain\queue\value_objects\JobPayload;
use app\domain\queue\value_objects\QueueName;
use app\infrastructure\queue\ContainerJobRegistry;
use app\usecases\queue\ProcessNextJobUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockFailedJobRepository;
use tests\unit\mocks\repositories\MockJobRepository;

/**
 * Unit tests for ProcessNextJobUseCase.
 */
class ProcessNextJobUseCaseTest extends TestCase
{
	private MockJobRepository $job_repository;
	private MockFailedJobRepository $failed_job_repository;
	private ContainerJobRegistry $job_registry;
	private ProcessNextJobUseCase $use_case;

	protected function setUp(): void
	{
		parent::setUp();
		$this->job_repository = new MockJobRepository();
		$this->failed_job_repository = new MockFailedJobRepository();
		$this->job_registry = new ContainerJobRegistry();
		$this->use_case = new ProcessNextJobUseCase(
			$this->job_repository,
			$this->failed_job_repository,
			$this->job_registry
		);
	}

	/**
	 * Test execute returns false when all queues are empty.
	 *
	 * @return void
	 */
	public function test_returns_false_when_queues_are_empty(): void
	{
		$processed = $this->use_case->execute([QueueName::high(), QueueName::default(), QueueName::low()]);

		$this->assertFalse($processed);
		$this->assertCount(0, $this->failed_job_repository->find_all());
	}

	/**
	 * Test worker processes queues strictly in priority order (high before default before low).
	 *
	 * @return void
	 */
	public function test_respects_queue_priority_order(): void
	{
		$execution_order = [];

		$this->job_registry->register('TestJob', static function () use (&$execution_order): JobHandlerInterface {
			return new class($execution_order) implements JobHandlerInterface
			{
				/** @var array<int, string> */
				private array $log;

				public function __construct(array &$log)
				{
					$this->log = &$log;
				}

				public function handle(JobPayload $payload): void
				{
					$this->log[] = (string) $payload->get('label');
				}
			};
		});

		$this->job_repository->enqueue(Job::create(QueueName::low(), 'TestJob', ['label' => 'low-1']));
		$this->job_repository->enqueue(Job::create(QueueName::default(), 'TestJob', ['label' => 'default-1']));
		$this->job_repository->enqueue(Job::create(QueueName::high(), 'TestJob', ['label' => 'high-1']));

		$this->assertTrue($this->use_case->execute(['high', 'default', 'low']));
		$this->assertTrue($this->use_case->execute(['high', 'default', 'low']));
		$this->assertTrue($this->use_case->execute(['high', 'default', 'low']));
		$this->assertFalse($this->use_case->execute(['high', 'default', 'low']));

		$this->assertSame(['high-1', 'default-1', 'low-1'], $execution_order);
		$this->assertCount(0, $this->job_repository->get_all());
	}

	/**
	 * Test transient failure schedules retry with exponential backoff.
	 *
	 * @return void
	 */
	public function test_transient_failure_releases_job_with_exponential_backoff(): void
	{
		$this->job_registry->register('FailingJob', static function (): JobHandlerInterface {
			return new class implements JobHandlerInterface
			{
				public function handle(JobPayload $payload): void
				{
					throw new \RuntimeException('Gateway timeout');
				}
			};
		});

		$this->job_repository->enqueue(Job::create(QueueName::default(), 'FailingJob', ['id' => 1], 3));

		$before_timestamp = time();
		$result = $this->use_case->execute([QueueName::default()], 300, 30);

		$this->assertTrue($result);
		$this->assertCount(0, $this->failed_job_repository->find_all());

		$remaining_jobs = $this->job_repository->get_all();
		$this->assertCount(1, $remaining_jobs);
		$this->assertSame(1, $remaining_jobs[0]->get_attempts());
		$this->assertNull($remaining_jobs[0]->get_reserved_at());
		$this->assertStringContainsString('Gateway timeout', (string) $remaining_jobs[0]->get_last_error());
		$this->assertGreaterThanOrEqual($before_timestamp + 28, $remaining_jobs[0]->get_available_at()->getTimestamp());
	}

	/**
	 * Test job is moved to failed_jobs when reaching max_attempts.
	 *
	 * @return void
	 */
	public function test_moves_job_to_failed_jobs_when_max_attempts_reached(): void
	{
		$this->job_registry->register('AlwaysFailJob', static function (): JobHandlerInterface {
			return new class implements JobHandlerInterface
			{
				public function handle(JobPayload $payload): void
				{
					throw new \RuntimeException('Permanent downstream failure');
				}
			};
		});

		$this->job_repository->enqueue(Job::create(
			QueueName::default(),
			'AlwaysFailJob',
			['event_id' => 50],
			2,
			1
		));

		$result = $this->use_case->execute([QueueName::default()]);

		$this->assertTrue($result);
		$this->assertCount(0, $this->job_repository->get_all());

		$failed_jobs = $this->failed_job_repository->find_all();
		$this->assertCount(1, $failed_jobs);
		$this->assertSame('AlwaysFailJob', $failed_jobs[0]->get_job_class());
		$this->assertSame(2, $failed_jobs[0]->get_attempts());
		$this->assertSame(50, $failed_jobs[0]->get_payload()->get('event_id'));
		$this->assertStringContainsString('Permanent downstream failure', $failed_jobs[0]->get_exception());
	}

	/**
	 * Test unregistered job handler moves job directly to failed_jobs without retrying.
	 *
	 * @return void
	 */
	public function test_unregistered_handler_moves_job_directly_to_failed_jobs(): void
	{
		$this->job_repository->enqueue(Job::create(
			QueueName::default(),
			'App\\Jobs\\MissingHandler',
			['foo' => 'bar'],
			5
		));

		$result = $this->use_case->execute([QueueName::default()]);

		$this->assertTrue($result);
		$this->assertCount(0, $this->job_repository->get_all());

		$failed_jobs = $this->failed_job_repository->find_all();
		$this->assertCount(1, $failed_jobs);
		$this->assertStringContainsString('Job handler not registered: App\\Jobs\\MissingHandler', $failed_jobs[0]->get_exception());
	}

	/**
	 * Test corrupted JSON payload moves job directly to failed_jobs without extra retries.
	 *
	 * @return void
	 */
	public function test_corrupted_payload_moves_job_directly_to_failed_jobs(): void
	{
		$corrupted_job = Job::create(
			QueueName::default(),
			'App\\Jobs\\SomeJob',
			[],
			5,
			0,
			null,
			new DateTime(),
			null,
			null,
			new DateTime(),
			'{invalid-json'
		);

		$this->job_repository->enqueue($corrupted_job);

		$result = $this->use_case->execute([QueueName::default()]);

		$this->assertTrue($result);
		$this->assertCount(0, $this->job_repository->get_all());

		$failed_jobs = $this->failed_job_repository->find_all();
		$this->assertCount(1, $failed_jobs);
		$this->assertSame('{invalid-json', $failed_jobs[0]->get_payload()->get('raw'));
		$this->assertStringContainsString('Invalid job payload', $failed_jobs[0]->get_exception());
	}

	/**
	 * Test structural ValidationException from handler moves job straight to failed_jobs without retrying.
	 *
	 * @return void
	 */
	public function test_validation_exception_in_handler_moves_directly_to_failed_jobs(): void
	{
		$this->job_registry->register('StrictPayloadJob', static function (): JobHandlerInterface {
			return new class implements JobHandlerInterface
			{
				public function handle(JobPayload $payload): void
				{
					throw new ValidationException('Invalid job payload');
				}
			};
		});

		$this->job_repository->enqueue(Job::create(QueueName::default(), 'StrictPayloadJob', ['unexpected' => 1], 3));

		$result = $this->use_case->execute([QueueName::default()]);

		$this->assertTrue($result);
		$this->assertCount(0, $this->job_repository->get_all());

		$failed_jobs = $this->failed_job_repository->find_all();
		$this->assertCount(1, $failed_jobs);
		$this->assertStringContainsString('Invalid job payload', $failed_jobs[0]->get_exception());
	}

	/**
	 * Test stale lock exceeding reserve timeout is recovered and executed.
	 *
	 * @return void
	 */
	public function test_stale_locked_job_is_recovered_after_timeout(): void
	{
		$handled = false;
		$this->job_registry->register('RecoverableJob', static function () use (&$handled): JobHandlerInterface {
			return new class($handled) implements JobHandlerInterface
			{
				private bool $flag;

				public function __construct(bool &$flag)
				{
					$this->flag = &$flag;
				}

				public function handle(JobPayload $payload): void
				{
					$this->flag = true;
				}
			};
		});

		$stale_reserved_at = (new DateTime())->modify('-400 seconds');
		$this->job_repository->enqueue(Job::create(
			QueueName::default(),
			'RecoverableJob',
			['ok' => true],
			3,
			1,
			null,
			(new DateTime())->modify('-400 seconds'),
			$stale_reserved_at
		));

		$result = $this->use_case->execute([QueueName::default()], 300);

		$this->assertTrue($result);
		$this->assertTrue($handled);
		$this->assertCount(0, $this->job_repository->get_all());
	}
}
