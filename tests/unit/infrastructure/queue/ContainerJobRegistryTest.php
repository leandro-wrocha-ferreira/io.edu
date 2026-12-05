<?php

namespace tests\unit\infrastructure\queue;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\queue\JobHandlerInterface;
use app\domain\queue\value_objects\JobPayload;
use app\infrastructure\queue\ContainerJobRegistry;
use app\infrastructure\queue\jobs\SendTransactionalEmailJob;
use app\usecases\sales\jobs\ProcessPaymentWebhookJob;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for ContainerJobRegistry.
 */
class ContainerJobRegistryTest extends TestCase
{
	/**
	 * Test default handler registration includes ProcessPaymentWebhookJob.
	 *
	 * @return void
	 */
	public function test_registers_default_payment_webhook_job(): void
	{
		$registry = new ContainerJobRegistry();

		$this->assertTrue($registry->has(ProcessPaymentWebhookJob::class));
		$this->assertTrue($registry->has(SendTransactionalEmailJob::class));
		$this->assertFalse($registry->has('App\\Jobs\\NonExistentJob'));
	}

	/**
	 * Test custom job handler resolver returns expected JobHandlerInterface instance.
	 *
	 * @return void
	 */
	public function test_resolves_registered_custom_handler(): void
	{
		$handler = new class implements JobHandlerInterface
		{
			public function handle(JobPayload $payload): void
			{
			}
		};

		$registry = new ContainerJobRegistry([
			'Custom\\SampleJob' => static fn(): JobHandlerInterface => $handler,
		]);

		$this->assertTrue($registry->has('Custom\\SampleJob'));
		$this->assertSame($handler, $registry->resolve('Custom\\SampleJob'));
	}

	/**
	 * Test resolving an unregistered job class throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_resolve_unregistered_handler_throws_not_found(): void
	{
		$registry = new ContainerJobRegistry();

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Job handler not registered: UnknownJob');

		$registry->resolve('UnknownJob');
	}

	/**
	 * Test resolver returning non-JobHandlerInterface throws ValidationException.
	 *
	 * @return void
	 */
	public function test_resolve_invalid_handler_type_throws_validation_exception(): void
	{
		$registry = new ContainerJobRegistry([
			'InvalidHandlerJob' => static fn(): object => new \stdClass(),
		]);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Resolved handler for InvalidHandlerJob must implement JobHandlerInterface');

		$registry->resolve('InvalidHandlerJob');
	}
}
