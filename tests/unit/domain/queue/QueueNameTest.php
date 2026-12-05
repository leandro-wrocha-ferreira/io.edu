<?php

namespace tests\unit\domain\queue;

use app\domain\exceptions\ValidationException;
use app\domain\queue\constants\QueuePriority;
use app\domain\queue\value_objects\QueueName;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for QueueName Value Object and QueuePriority constants.
 */
class QueueNameTest extends TestCase
{
	/**
	 * Test factory helpers and normalization for valid queue names.
	 *
	 * @return void
	 */
	public function test_creates_valid_queue_names(): void
	{
		$high = QueueName::high();
		$default = QueueName::default();
		$low = QueueName::low();
		$trimmed = new QueueName('  HIGH ');

		$this->assertSame(QueuePriority::HIGH, (string) $high);
		$this->assertSame(QueuePriority::DEFAULT, (string) $default);
		$this->assertSame(QueuePriority::LOW, (string) $low);
		$this->assertSame(QueuePriority::HIGH, $trimmed->get_value());
		$this->assertTrue($high->equals($trimmed));
		$this->assertFalse($high->equals($low));
		$this->assertTrue(QueuePriority::is_valid('default'));
		$this->assertFalse(QueuePriority::is_valid('urgent'));
	}

	/**
	 * Test invalid queue name throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_queue_name_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid queue name');

		new QueueName('critical');
	}
}
