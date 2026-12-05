<?php

namespace tests\unit\domain\queue;

use app\domain\exceptions\ValidationException;
use app\domain\queue\FailedJob;
use app\domain\queue\Job;
use app\domain\queue\value_objects\QueueName;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Job and FailedJob domain entities.
 */
class JobTest extends TestCase
{
	/**
	 * Test job creation, retry eligibility, and exponential backoff calculation.
	 *
	 * @return void
	 */
	public function test_exponential_backoff_and_retry_eligibility(): void
	{
		$job = Job::create(QueueName::high(), 'App\\Jobs\\SendEmail', ['user_id' => 7], 3);

		$this->assertSame('high', (string) $job->get_queue());
		$this->assertSame(0, $job->get_attempts());
		$this->assertTrue($job->can_retry());
		$this->assertTrue($job->has_valid_payload());

		$job->reserve();
		$this->assertSame(1, $job->get_attempts());
		$this->assertNotNull($job->get_reserved_at());
		$this->assertTrue($job->can_retry());

		$first_retry_at = $job->calculate_next_available_at(30);
		$first_diff = $first_retry_at->getTimestamp() - time();
		$this->assertGreaterThanOrEqual(28, $first_diff);
		$this->assertLessThanOrEqual(32, $first_diff);

		$job->release_for_retry($first_retry_at, 'Temporary error');
		$this->assertNull($job->get_reserved_at());
		$this->assertSame('Temporary error', $job->get_last_error());

		$job->reserve();
		$this->assertSame(2, $job->get_attempts());
		$second_retry_at = $job->calculate_next_available_at(30);
		$second_diff = $second_retry_at->getTimestamp() - time();
		$this->assertGreaterThanOrEqual(58, $second_diff);
		$this->assertLessThanOrEqual(62, $second_diff);

		$job->reserve();
		$this->assertSame(3, $job->get_attempts());
		$this->assertFalse($job->can_retry());
	}

	/**
	 * Test empty job class throws ValidationException.
	 *
	 * @return void
	 */
	public function test_empty_job_class_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Job class cannot be empty');

		Job::create(QueueName::default(), '   ', ['foo' => 'bar']);
	}

	/**
	 * Test FailedJob::from_job preserves corrupted raw payload safely.
	 *
	 * @return void
	 */
	public function test_failed_job_from_corrupted_job_wraps_raw_payload(): void
	{
		$corrupted_job = Job::create(
			QueueName::default(),
			'App\\Jobs\\Broken',
			[],
			3,
			1,
			null,
			new DateTime(),
			null,
			99,
			new DateTime(),
			'{invalid-json'
		);

		$this->assertFalse($corrupted_job->has_valid_payload());

		$failed_job = FailedJob::from_job($corrupted_job, 'Invalid JSON payload');
		$this->assertSame(99, $failed_job->get_original_job_id());
		$this->assertSame('{invalid-json', $failed_job->get_payload()->get('raw'));
		$this->assertSame('Invalid JSON payload', $failed_job->get_exception());
	}
}
