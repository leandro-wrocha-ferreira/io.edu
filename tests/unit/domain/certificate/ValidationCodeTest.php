<?php

namespace tests\unit\domain\certificate;

use app\domain\certificate\value_objects\ValidationCode;
use app\domain\exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for ValidationCode Value Object.
 */
class ValidationCodeTest extends TestCase
{
	/**
	 * Test generating random validation codes follows canonical format.
	 *
	 * @return void
	 */
	public function test_generate_creates_valid_formatted_code(): void
	{
		$code = ValidationCode::generate();

		$this->assertMatchesRegularExpression('/^CERT-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', (string) $code);
		$this->assertSame((string) $code, $code->get_value());
	}

	/**
	 * Test constructor normalizes lowercase and whitespace.
	 *
	 * @return void
	 */
	public function test_normalizes_lowercase_and_whitespace(): void
	{
		$code = new ValidationCode('  cert-8f3a-92c1-4b7e  ');

		$this->assertSame('CERT-8F3A-92C1-4B7E', (string) $code);
		$this->assertTrue($code->equals(new ValidationCode('CERT-8F3A-92C1-4B7E')));
	}

	/**
	 * Test invalid validation code format throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_format_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		new ValidationCode('INVALID-CODE-123');
	}
}
