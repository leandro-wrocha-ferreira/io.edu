<?php

namespace tests\unit\domain\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use PHPUnit\Framework\TestCase;

/**
 * Test suite for AuthProviderSetting entity.
 */
class AuthProviderSettingTest extends TestCase
{
	/**
	 * Test magic link TTL boundaries and auto register synchronization.
	 *
	 * @return void
	 */
	public function test_magic_link_ttl_and_settings_json(): void
	{
		$setting = AuthProviderSetting::create(AuthProvider::MAGIC_LINK, true);
		$this->assertSame(15, $setting->get_magic_link_ttl_minutes());

		$setting->update_magic_link_ttl(30, 1);
		$setting->set_allow_auto_register(true, 1);

		$this->assertSame(30, $setting->get_magic_link_ttl_minutes());
		$this->assertTrue($setting->allows_auto_register());
		$this->assertStringContainsString('"ttl_minutes":30', (string) $setting->get_settings_json());
		$this->assertStringContainsString('"allow_auto_register":true', (string) $setting->get_settings_json());
	}

	/**
	 * Test invalid magic link TTL below 5 throws ValidationException.
	 *
	 * @return void
	 */
	public function test_magic_link_ttl_out_of_range_throws_validation_exception(): void
	{
		$setting = AuthProviderSetting::create(AuthProvider::MAGIC_LINK, true);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Magic link TTL must be between 5 and 60 minutes');

		$setting->update_magic_link_ttl(4);
	}

	/**
	 * Test enabling in-development OAuth provider throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_enabling_in_development_provider_throws_forbidden_exception(): void
	{
		$setting = AuthProviderSetting::create(AuthProvider::GOOGLE, false, 'client-id', 'encrypted-secret');
		$this->assertTrue($setting->is_in_development());

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('This authentication provider is currently in development');

		$setting->enable(1);
	}

	/**
	 * Test OAuth credentials preservation when blank secret is passed.
	 *
	 * @return void
	 */
	public function test_oauth_credentials_preserve_existing_secret(): void
	{
		$setting = AuthProviderSetting::create(AuthProvider::MICROSOFT, false, 'old-id', 'old-secret', 'common');
		$this->assertTrue($setting->has_secret());
		$this->assertTrue($setting->has_oauth_credentials());

		$setting->update_oauth_credentials('new-id', null, '', true, 2);

		$this->assertSame('new-id', $setting->get_client_id());
		$this->assertSame('old-secret', $setting->get_client_secret_encrypted());
		$this->assertSame('common', $setting->get_tenant_id());
	}
}
