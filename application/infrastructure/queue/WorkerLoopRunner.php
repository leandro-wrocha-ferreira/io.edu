<?php

namespace app\infrastructure\queue;

use app\domain\queue\value_objects\QueueName;
use app\usecases\queue\ProcessNextJobUseCase;

/**
 * Resilient loop runner for the asynchronous CLI queue worker.
 */
class WorkerLoopRunner
{
	private ProcessNextJobUseCase $process_next_job_use_case;
	private bool $should_stop = false;

	/**
	 * Constructor.
	 *
	 * @param ProcessNextJobUseCase $process_next_job_use_case Job processing use case
	 */
	public function __construct(ProcessNextJobUseCase $process_next_job_use_case)
	{
		$this->process_next_job_use_case = $process_next_job_use_case;
	}

	/**
	 * Execute the worker loop until limits are reached or a stop signal is received.
	 *
	 * @param array<int, QueueName|string> $queues Queues ordered by priority
	 * @param int $sleep_seconds Sleep duration in seconds when idle
	 * @param int $max_jobs Maximum jobs to process before graceful exit
	 * @param int $max_memory_mb Maximum memory threshold in MB before graceful exit
	 * @param bool $once Whether to run only a single iteration
	 * @param int $reserve_timeout_seconds Stale lock timeout in seconds
	 * @param int $base_delay_seconds Base exponential backoff delay in seconds
	 * @param callable|null $reconnect_callback Callback to verify/reconnect MySQL
	 * @param callable|null $output_callback Optional line logger callback
	 * @return int Total jobs processed (or attempted) in this run
	 */
	public function run(
		array $queues,
		int $sleep_seconds = 1,
		int $max_jobs = 500,
		int $max_memory_mb = 128,
		bool $once = false,
		int $reserve_timeout_seconds = 300,
		int $base_delay_seconds = 30,
		?callable $reconnect_callback = null,
		?callable $output_callback = null
	): int
	{
		$this->register_signal_handlers();

		$processed_count = 0;
		$sleep_microseconds = max(100000, $sleep_seconds * 1000000);

		while (!$this->should_stop) {
			if ($reconnect_callback !== null) {
				$reconnect_callback();
			}

			$did_work = false;
			try {
				$did_work = $this->process_next_job_use_case->execute(
					$queues,
					$reserve_timeout_seconds,
					$base_delay_seconds
				);
			} catch (\Throwable $throwable) {
				if ($output_callback !== null) {
					$output_callback('[worker] Error during job poll/execution: ' . $throwable->getMessage());
				}
				if ($reconnect_callback !== null) {
					$reconnect_callback();
				}
				if ($once) {
					break;
				}
				usleep($sleep_microseconds);
				continue;
			}

			if ($did_work) {
				$processed_count++;
				if ($output_callback !== null) {
					$output_callback("[worker] Handled job #{$processed_count}");
				}
			}

			if ($once) {
				break;
			}

			if ($processed_count >= max(1, $max_jobs)) {
				if ($output_callback !== null) {
					$output_callback("[worker] Reached max jobs limit ({$max_jobs}). Shutting down gracefully.");
				}
				break;
			}

			$memory_mb = memory_get_usage(true) / 1024 / 1024;
			if ($memory_mb >= max(16, $max_memory_mb)) {
				if ($output_callback !== null) {
					$output_callback("[worker] Reached max memory limit ({$max_memory_mb}MB). Shutting down gracefully.");
				}
				break;
			}

			if (!$did_work) {
				usleep($sleep_microseconds);
			}
		}

		return $processed_count;
	}

	/**
	 * Request graceful shutdown after the current job iteration completes.
	 *
	 * @return void
	 */
	public function stop(): void
	{
		$this->should_stop = true;
	}

	/**
	 * Register POSIX signal handlers when pcntl extension is available.
	 *
	 * @return void
	 */
	private function register_signal_handlers(): void
	{
		if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
			pcntl_async_signals(true);
			pcntl_signal(SIGTERM, function (): void {
				$this->stop();
			});
			pcntl_signal(SIGINT, function (): void {
				$this->stop();
			});
		}
	}
}
