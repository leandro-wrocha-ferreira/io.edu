<?php

namespace app\infrastructure\queue;

use app\domain\queue\JobHandlerInterface;

/**
 * Contract for resolving job handler instances by job class or identifier.
 */
interface JobRegistryInterface
{
	/**
	 * Determine whether a handler is registered for the given job class.
	 *
	 * @param string $job_class Job class name or canonical identifier
	 * @return bool
	 */
	public function has(string $job_class): bool;

	/**
	 * Resolve a JobHandlerInterface instance for the given job class.
	 *
	 * @param string $job_class Job class name or canonical identifier
	 * @return JobHandlerInterface
	 */
	public function resolve(string $job_class): JobHandlerInterface;
}
