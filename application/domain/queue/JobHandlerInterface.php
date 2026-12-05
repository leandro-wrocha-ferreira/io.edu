<?php

namespace app\domain\queue;

use app\domain\queue\value_objects\JobPayload;

/**
 * Contract implemented by all asynchronous job consumers.
 */
interface JobHandlerInterface
{
	/**
	 * Execute the queued job using the provided immutable payload.
	 *
	 * @param JobPayload $payload Deserialized job payload
	 * @return void
	 */
	public function handle(JobPayload $payload): void;
}
