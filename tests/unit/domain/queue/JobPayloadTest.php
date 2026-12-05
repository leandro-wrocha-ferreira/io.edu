<?php

namespace tests\unit\domain\queue;

use app\domain\exceptions\ValidationException;
use app\domain\queue\value_objects\JobPayload;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for JobPayload Value Object.
 */
class JobPayloadTest extends TestCase
{
	/**
	 * Test payload construction, getters, and JSON serialization.
	 *
	 * @return void
	 */
	public function test_constructs_and_serializes_payload(): void
	{
		$payload = new JobPayload([
			'webhook_event_id' => 42,
			'provider' => 'asaas',
		]);

		$this->assertTrue($payload->has('webhook_event_id'));
		$this->assertFalse($payload->has('missing'));
		$this->assertSame(42, $payload->get('webhook_event_id'));
		$this->assertSame('fallback', $payload->get('missing', 'fallback'));
		$this->assertSame(['webhook_event_id' => 42, 'provider' => 'asaas'], $payload->to_array());
		$this->assertSame('{"webhook_event_id":42,"provider":"asaas"}', (string) $payload);
	}

	/**
	 * Test reconstructing payload from valid JSON string.
	 *
	 * @return void
	 */
	public function test_reconstructs_from_valid_json(): void
	{
		$payload = JobPayload::from_json('{"user_id":10,"action":"welcome"}');

		$this->assertSame(10, $payload->get('user_id'));
		$this->assertSame('welcome', $payload->get('action'));
	}

	/**
	 * Test invalid UTF-8 / non-serializable data throws ValidationException.
	 *
	 * @return void
	 */
	public function test_non_json_serializable_array_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid job payload');

		new JobPayload(['bad' => "\xB1\x31"]);
	}

	/**
	 * Test malformed JSON string throws ValidationException.
	 *
	 * @return void
	 */
	public function test_malformed_json_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid job payload');

		JobPayload::from_json('{broken_json');
	}

	/**
	 * Test scalar JSON value throws ValidationException.
	 *
	 * @return void
	 */
	public function test_scalar_json_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid job payload');

		JobPayload::from_json('"just-a-string"');
	}
}
