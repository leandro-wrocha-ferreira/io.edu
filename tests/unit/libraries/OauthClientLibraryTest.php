<?php

namespace tests\unit\libraries;

use app\domain\exceptions\AppException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use PHPUnit\Framework\TestCase;

require_once APPPATH . 'libraries/Oauth_client_library.php';

/**
 * Test suite for Oauth_client_library OAuth2/OIDC and PKCE S256 client.
 */
class OauthClientLibraryTest extends TestCase
{
	/**
	 * Test building Google authorization URL with PKCE S256 challenge.
	 *
	 * @return void
	 */
	public function test_build_google_authorization_url_includes_pkce_s256(): void
	{
		$library = new \Oauth_client_library();
		$setting = AuthProviderSetting::create(AuthProvider::GOOGLE, false, 'google-client-id', 'enc-secret');
		$verifier = 'test-verifier-string-1234567890';
		$expected_challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

		$url = $library->build_authorization_url(
			$setting,
			'plain-secret',
			'http://localhost:8080/entrar/oauth/callback/google',
			'state-abc',
			$verifier
		);

		$this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
		parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
		$this->assertSame('google-client-id', $query['client_id'] ?? null);
		$this->assertSame('state-abc', $query['state'] ?? null);
		$this->assertSame('S256', $query['code_challenge_method'] ?? null);
		$this->assertSame($expected_challenge, $query['code_challenge'] ?? null);
	}

	/**
	 * Test building Microsoft Entra authorization URL using configured tenant.
	 *
	 * @return void
	 */
	public function test_build_microsoft_authorization_url_uses_tenant(): void
	{
		$library = new \Oauth_client_library();
		$setting = AuthProviderSetting::create(AuthProvider::MICROSOFT, false, 'ms-client-id', 'enc-secret', 'my-tenant');

		$url = $library->build_authorization_url(
			$setting,
			'plain-secret',
			'http://localhost:8080/entrar/oauth/callback/microsoft',
			'state-xyz',
			'verifier-xyz'
		);

		$this->assertStringStartsWith('https://login.microsoftonline.com/my-tenant/oauth2/v2.0/authorize?', $url);
		parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
		$this->assertSame('ms-client-id', $query['client_id'] ?? null);
		$this->assertSame('S256', $query['code_challenge_method'] ?? null);
	}

	/**
	 * Test exchanging code and parsing Google OIDC user profile via injected HTTP requester.
	 *
	 * @return void
	 */
	public function test_fetch_google_user_profile_parses_userinfo_response(): void
	{
		$calls = [];
		$requester = static function (string $method, string $url, ?string $body, array $headers) use (&$calls): array {
			$calls[] = ['method' => $method, 'url' => $url, 'body' => $body];

			if (str_contains($url, 'oauth2.googleapis.com/token')) {
				return [
					'status_code' => 200,
					'body' => json_encode([
						'access_token' => 'google-access-token',
						'token_type' => 'Bearer',
					]),
				];
			}

			return [
				'status_code' => 200,
				'body' => json_encode([
					'sub' => 'google-100200',
					'email' => 'maria.google@example.com',
					'email_verified' => true,
					'name' => 'Maria Google',
				]),
			];
		};

		$library = new \Oauth_client_library(['http_requester' => $requester]);
		$setting = AuthProviderSetting::create(AuthProvider::GOOGLE, false, 'google-client-id', 'enc-secret');

		$profile = $library->fetch_user_profile(
			$setting,
			'plain-secret',
			'http://localhost:8080/entrar/oauth/callback/google',
			'auth-code-1',
			'verifier-1'
		);

		$this->assertCount(2, $calls);
		$this->assertSame('google', (string) $profile->get_provider());
		$this->assertSame('google-100200', $profile->get_provider_user_id());
		$this->assertSame('maria.google@example.com', (string) $profile->get_email());
		$this->assertSame('Maria Google', $profile->get_name());
		$this->assertTrue($profile->is_email_verified());
	}

	/**
	 * Test exchanging code and parsing Microsoft OIDC user profile including id_token fallback.
	 *
	 * @return void
	 */
	public function test_fetch_microsoft_user_profile_parses_userinfo_and_id_token(): void
	{
		$jwt_payload = rtrim(strtr(base64_encode((string) json_encode([
			'oid' => 'ms-oid-987',
			'email' => 'joao@outlook.com',
			'email_verified' => true,
			'name' => 'João Outlook',
		])), '+/', '-_'), '=');
		$fake_jwt = 'header.' . $jwt_payload . '.sig';

		$requester = static function (string $method, string $url) use ($fake_jwt): array {
			if (str_contains($url, '/oauth2/v2.0/token')) {
				return [
					'status_code' => 200,
					'body' => json_encode([
						'access_token' => 'ms-access-token',
						'id_token' => $fake_jwt,
					]),
				];
			}

			return [
				'status_code' => 200,
				'body' => json_encode([
					'sub' => 'ms-oid-987',
					'email' => 'joao@outlook.com',
					'name' => 'João Outlook',
				]),
			];
		};

		$library = new \Oauth_client_library(['http_requester' => $requester]);
		$setting = AuthProviderSetting::create(AuthProvider::MICROSOFT, false, 'ms-client-id', 'enc-secret', 'common');

		$profile = $library->fetch_user_profile(
			$setting,
			'plain-secret',
			'http://localhost:8080/entrar/oauth/callback/microsoft',
			'ms-code',
			'ms-verifier'
		);

		$this->assertSame('microsoft', (string) $profile->get_provider());
		$this->assertSame('ms-oid-987', $profile->get_provider_user_id());
		$this->assertSame('joao@outlook.com', (string) $profile->get_email());
		$this->assertTrue($profile->is_email_verified());
	}

	/**
	 * Test provider HTTP error throws AppException.
	 *
	 * @return void
	 */
	public function test_provider_http_failure_throws_app_exception(): void
	{
		$requester = static function (): array {
			return [
				'status_code' => 400,
				'body' => json_encode(['error' => 'invalid_grant']),
			];
		};

		$library = new \Oauth_client_library(['http_requester' => $requester]);
		$setting = AuthProviderSetting::create(AuthProvider::GOOGLE, false, 'google-client-id', 'enc-secret');

		$this->expectException(AppException::class);
		$this->expectExceptionMessage('Failed to communicate with OAuth provider');

		$library->fetch_user_profile(
			$setting,
			'plain-secret',
			'http://localhost:8080/entrar/oauth/callback/google',
			'bad-code',
			'verifier'
		);
	}
}
