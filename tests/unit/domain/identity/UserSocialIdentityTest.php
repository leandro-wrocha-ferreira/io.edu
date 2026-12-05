<?php

namespace tests\unit\domain\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\UserSocialIdentity;
use app\domain\identity\value_objects\Email;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Test suite for UserSocialIdentity entity.
 */
class UserSocialIdentityTest extends TestCase
{
	/**
	 * Test creating social identity and recording login updates.
	 *
	 * @return void
	 */
	public function test_create_and_record_login(): void
	{
		$identity = UserSocialIdentity::create(
			10,
			AuthProvider::GOOGLE,
			'google-sub-999',
			new Email('user@gmail.com')
		);

		$this->assertSame(10, $identity->get_user_id());
		$this->assertSame('google', (string) $identity->get_provider());
		$this->assertSame('google-sub-999', $identity->get_provider_user_id());
		$this->assertNull($identity->get_last_login_at());

		$login_time = new DateTime('2026-12-01 12:00:00');
		$identity->record_login($login_time, new Email('updated@gmail.com'));

		$this->assertSame($login_time, $identity->get_last_login_at());
		$this->assertSame('updated@gmail.com', (string) $identity->get_provider_email());
	}

	/**
	 * Test that non-OAuth provider throws ValidationException.
	 *
	 * @return void
	 */
	public function test_non_oauth_provider_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid authentication provider');

		UserSocialIdentity::create(10, AuthProvider::PASSWORD, 'sub-1', new Email('user@example.com'));
	}
}
