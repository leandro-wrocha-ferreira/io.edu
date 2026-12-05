<?php

namespace tests\unit\infrastructure\queue;

use app\domain\queue\Job;
use app\domain\queue\JobHandlerInterface;
use app\domain\queue\value_objects\JobPayload;
use app\domain\queue\value_objects\QueueName;
use app\infrastructure\queue\ContainerJobRegistry;
use app\infrastructure\queue\WorkerLoopRunner;
use app\usecases\queue\ProcessNextJobUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockFailedJobRepository;
use tests\unit\mocks\repositories\MockJobRepository;

/**
 * Unit tests for WorkerLoopRunner.
 */
class WorkerLoopRunnerTest extends TestCase
{
	/**
	 * Test runner stops after processing max_jobs limit and invokes reconnect callback.
	 *
	 * @return void
	 */
	public function test_runner_stops_at_max_jobs_limit(): void
	{
		$job_repository = new MockJobRepository();
		$failed_job_repository = new MockFailedJobRepository();
		$handled_ids = [];

		$registry = new ContainerJobRegistry([
			'LoopTestJob' => static function () use (&$handled_ids): JobHandlerInterface {
				return new class($handled_ids) implements JobHandlerInterface
				{
					/** @var array<int, int> */
					private array $ids;

					public function __construct(array &$ids)
					{
						$this->ids = &$ids;
					}

					public function handle(JobPayload $payload): void
					{
						$this->ids[] = (int) $payload->get('seq');
					}
				};
			},
		]);

		$job_repository->enqueue(Job::create(QueueName::high(), 'LoopTestJob', ['seq' => 1]));
		$job_repository->enqueue(Job::create(QueueName::high(), 'LoopTestJob', ['seq' => 2]));
		$job_repository->enqueue(Job::create(QueueName::high(), 'LoopTestJob', ['seq' => 3]));

		$use_case = new ProcessNextJobUseCase($job_repository, $failed_job_repository, $registry);
		$runner = new WorkerLoopRunner($use_case);

		$reconnect_calls = 0;
		$output_lines = [];

		$processed = $runner->run(
			[QueueName::high()],
			1,
			2,
			128,
			false,
			300,
			30,
			static function () use (&$reconnect_calls): void {
				$reconnect_calls++;
			},
			static function (string $line) use (&$output_lines): void {
				$output_lines[] = $line;
			}
		);

		$this->assertSame(2, $processed);
		$this->assertSame([1, 2], $handled_ids);
		$this->assertSame(2, $reconnect_calls);
		$this->assertCount(1, $job_repository->get_all());
		$this->assertNotEmpty($output_lines);
	}

	/**
	 * Test runner in once mode stops after a single idle poll.
	 *
	 * @return void
	 */
	public function test_runner_once_mode_exits_after_one_iteration(): void
	{
		$use_case = new ProcessNextJobUseCase(
			new MockJobRepository(),
			new MockFailedJobRepository(),
			new ContainerJobRegistry()
		);
		$runner = new WorkerLoopRunner($use_case);

		$processed = $runner->run([QueueName::default()], 1, 500, 128, true);

		$this->assertSame(0, $processed);
	}
}
