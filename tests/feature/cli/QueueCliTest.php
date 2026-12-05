<?php

namespace tests\feature\cli;

use tests\feature\FeatureTestCase;

/**
 * Feature tests ensuring CLI Queue controller blocks HTTP access with 403 Forbidden.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class QueueCliTest extends FeatureTestCase
{
	/**
	 * Test HTTP request to cli/queue/work returns 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_http_access_to_work_returns_403(): void
	{
		$response = $this->get('cli/queue/work');

		$response->assertStatus(403);
	}

	/**
	 * Test HTTP request to cli/queue/failed returns 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_http_access_to_failed_returns_403(): void
	{
		$response = $this->get('cli/queue/failed');

		$response->assertStatus(403);
	}

	/**
	 * Test HTTP request to cli/queue/retry returns 403 Forbidden.
	 *
	 * @return void
	 */
	public function test_http_access_to_retry_returns_403(): void
	{
		$response = $this->get('cli/queue/retry/all');

		$response->assertStatus(403);
	}
}
