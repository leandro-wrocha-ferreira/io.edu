<?php

namespace tests\unit\domain\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\value_objects\AuthProviderType;
use PHPUnit\Framework\TestCase;

/**
 * Test suite for AuthProvider constants and AuthProviderType Value Object.
 */
class AuthProviderTypeTest extends TestCase
{
	/**
	 * Test creating valid provider types and helper checks.
	 *
	 * @return void
	 */
	public function test_valid_provider_types(): void
	{
		$password = new AuthProviderType(' PASSWORD ');
		$magic = new AuthProviderType('magic_link');
		$google = new AuthProviderType('google');
		$microsoft = new AuthProviderType('microsoft');

		$this->assertSame(AuthProvider::PASSWORD, (string) $password);
		$this->assertFalse($password->is_oauth());
		$this->assertFalse($password->is_in_development());

		$this->assertSame(AuthProvider::MAGIC_LINK, (string) $magic);
		$this->assertFalse($magic->is_oauth());
		$this->assertFalse($magic->is_in_development());

		$this->assertSame(AuthProvider::GOOGLE, (string) $google);
		$this->assertTrue($google->is_oauth());
		$this->assertTrue($google->is_in_development());

		$this->assertSame(AuthProvider::MICROSOFT, (string) $microsoft);
		$this->assertTrue($microsoft->is_oauth());
		$this->assertTrue($microsoft->is_in_development());
		$this->assertTrue($google->equals(new AuthProviderType('google')));
	}

	/**
	 * Test that invalid provider identifier throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_provider_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid authentication provider');

		new AuthProviderType('facebook');
	}
}
