<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\queue\value_objects\QueueName;
use app\factories\ModelFactory;
use app\infrastructure\queue\ContainerJobRegistry;
use app\infrastructure\queue\MysqlQueueAdapter;
use app\infrastructure\queue\WorkerLoopRunner;
use app\usecases\queue\ListFailedJobsUseCase;
use app\usecases\queue\ProcessNextJobUseCase;
use app\usecases\queue\RetryFailedJobUseCase;

/**
 * CLI Queue Worker Controller.
 *
 * Provides command-line commands for processing queued background jobs,
 * inspecting failed jobs, and retrying dead-letter jobs.
 */
class Queue extends CI_Controller
{
	/**
	 * Constructor.
	 *
	 * Restricts controller execution strictly to the CLI SAPI.
	 */
	public function __construct()
	{
		parent::__construct();

		if (!is_cli()) {
			show_error('This controller can only be accessed from the command line.', 403);
		}
	}

	/**
	 * Run the queue worker loop to process pending jobs.
	 *
	 * Supported CLI options:
	 *   --queue=high,default,low
	 *   --sleep=1
	 *   --max-jobs=500
	 *   --max-memory=128
	 *   --reserve-timeout=300
	 *   --base-delay=30
	 *   --once
	 *
	 * @param string ...$arguments CLI option arguments
	 * @return void
	 */
	public function work(string ...$arguments): void
	{
		$options = $this->parse_cli_options($arguments);

		$raw_queues = (string) ($options['queue'] ?? 'high,default,low');
		$queues = $this->parse_queues($raw_queues);

		$sleep_seconds = max(1, (int) ($options['sleep'] ?? 1));
		$max_jobs = max(1, (int) ($options['max-jobs'] ?? 500));
		$max_memory_mb = max(16, (int) ($options['max-memory'] ?? 128));
		$reserve_timeout = max(10, (int) ($options['reserve-timeout'] ?? 300));
		$base_delay = max(1, (int) ($options['base-delay'] ?? 30));
		$once = (bool) ($options['once'] ?? false);

		/** @var \Job_model $job_model */
		$job_model = ModelFactory::make('job_model');
		/** @var \Failed_job_model $failed_job_model */
		$failed_job_model = ModelFactory::make('failed_job_model');

		$use_case = new ProcessNextJobUseCase(
			$job_model,
			$failed_job_model,
			new ContainerJobRegistry()
		);

		$runner = new WorkerLoopRunner($use_case);

		echo '[worker] Listening on queues: ' . implode(', ', array_map('strval', $queues)) . "\n";

		$runner->run(
			$queues,
			$sleep_seconds,
			$max_jobs,
			$max_memory_mb,
			$once,
			$reserve_timeout,
			$base_delay,
			[$job_model, 'reconnect_connection'],
			function (string $line): void {
				echo $line . "\n";
			}
		);
	}

	/**
	 * Display dead-letter failed jobs in an ASCII table.
	 *
	 * @param string|null $limit_argument Optional limit flag or integer string
	 * @return void
	 */
	public function failed(?string $limit_argument = null): void
	{
		$options = $this->parse_cli_options($limit_argument !== null ? [$limit_argument] : []);
		$limit = 50;
		if (isset($options['limit']) && is_numeric($options['limit'])) {
			$limit = max(1, (int) $options['limit']);
		} elseif ($limit_argument !== null && is_numeric($limit_argument)) {
			$limit = max(1, (int) $limit_argument);
		}

		$use_case = new ListFailedJobsUseCase(ModelFactory::make('failed_job_model'));
		$failed_jobs = $use_case->execute($limit);

		if (empty($failed_jobs)) {
			echo "No failed jobs found.\n";
			return;
		}

		echo str_repeat('-', 120) . "\n";
		echo sprintf(
			"%-6s | %-8s | %-42s | %-8s | %-19s | %s\n",
			'ID',
			'Queue',
			'Job',
			'Attempts',
			'Failed At',
			'Error'
		);
		echo str_repeat('-', 120) . "\n";

		foreach ($failed_jobs as $failed_job) {
			$first_error_line = strtok($failed_job->get_exception(), "\n") ?: '';
			if (strlen($first_error_line) > 30) {
				$first_error_line = substr($first_error_line, 0, 27) . '...';
			}

			$job_class = $failed_job->get_job_class();
			if (strlen($job_class) > 42) {
				$job_class = '...' . substr($job_class, -39);
			}

			echo sprintf(
				"%-6d | %-8s | %-42s | %-8d | %-19s | %s\n",
				(int) $failed_job->get_id(),
				(string) $failed_job->get_queue(),
				$job_class,
				$failed_job->get_attempts(),
				$failed_job->get_failed_at()->format('Y-m-d H:i:s'),
				$first_error_line
			);
		}

		echo str_repeat('-', 120) . "\n";
	}

	/**
	 * Re-enqueue a failed job by ID or all failed jobs ('all').
	 *
	 * @param string|null $target Failed job ID or 'all'
	 * @return void
	 */
	public function retry(?string $target = null): void
	{
		if ($target === null || trim($target) === '') {
			echo "Usage: php index.php cli/queue retry <id|all>\n";
			exit(1);
		}

		$job_model = ModelFactory::make('job_model');
		$failed_job_model = ModelFactory::make('failed_job_model');
		$transaction_model = ModelFactory::make('transaction_model');

		$use_case = new RetryFailedJobUseCase(
			$failed_job_model,
			new MysqlQueueAdapter($job_model),
			$transaction_model
		);

		$count = $use_case->execute($target);
		echo "Re-queued {$count} failed job(s).\n";
	}

	/**
	 * Parse --key=value and --flag CLI arguments.
	 *
	 * @param array<int, string> $arguments Method segment arguments from URI/CLI
	 * @return array<string, string|bool>
	 */
	private function parse_cli_options(array $arguments): array
	{
		$all_args = $arguments;
		if (isset($_SERVER['argv']) && is_array($_SERVER['argv'])) {
			$all_args = array_merge($all_args, array_slice($_SERVER['argv'], 1));
		}

		$options = [];
		foreach ($all_args as $argument) {
			if (preg_match('/^--([a-z0-9\-]+)=(.*)$/i', (string) $argument, $matches)) {
				$options[strtolower($matches[1])] = $matches[2];
			} elseif (preg_match('/^--([a-z0-9\-]+)$/i', (string) $argument, $matches)) {
				$options[strtolower($matches[1])] = true;
			}
		}

		return $options;
	}

	/**
	 * Parse comma-separated queue names into QueueName Value Objects.
	 *
	 * @param string $raw_queues Comma-separated queue names
	 * @return array<int, QueueName>
	 */
	private function parse_queues(string $raw_queues): array
	{
		$parts = array_filter(array_map('trim', explode(',', $raw_queues)), static fn(string $part): bool => $part !== '');
		if (empty($parts)) {
			return [
				QueueName::high(),
				QueueName::default(),
				QueueName::low(),
			];
		}

		$queues = [];
		foreach ($parts as $part) {
			$queues[] = new QueueName($part);
		}

		return $queues;
	}
}
