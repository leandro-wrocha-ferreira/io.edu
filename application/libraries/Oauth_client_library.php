<?php

defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\exceptions\AppException;
use app\domain\exceptions\UnauthorizedException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\services\OAuthProviderClientInterface;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\OAuthUserProfile;

/**
 * CI3 Library implementing standard OAuth 2.0 / OIDC with PKCE (S256)
 * directly over ext-curl for Google and Microsoft Entra ID (Outlook).
 */
class Oauth_client_library implements OAuthProviderClientInterface
{
	private const GOOGLE_AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
	private const GOOGLE_TOKEN_URL = 'https://oauth2.googleapis.com/token';
	private const GOOGLE_USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

	private const MICROSOFT_AUTH_BASE_URL = 'https://login.microsoftonline.com/';
	private const MICROSOFT_USERINFO_URL = 'https://graph.microsoft.com/oidc/userinfo';

	private int $timeout_seconds = 15;

	/** @var callable|null */
	private $http_requester = null;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $config Optional configuration (timeout_seconds, http_requester)
	 */
	public function __construct(array $config = [])
	{
		if (isset($config['timeout_seconds'])) {
			$this->timeout_seconds = max(1, (int) $config['timeout_seconds']);
		}

		if (isset($config['http_requester']) && is_callable($config['http_requester'])) {
			$this->http_requester = $config['http_requester'];
		}
	}

	/**
	 * Build the external OAuth 2.0 authorization URL with PKCE S256 challenge.
	 *
	 * @param AuthProviderSetting $setting Provider configuration entity
	 * @param string $client_secret Decrypted OAuth client secret
	 * @param string $redirect_uri Callback URI registered with provider
	 * @param string $state Random CSRF protection state
	 * @param string $code_verifier PKCE code verifier
	 * @return string External authorization URL
	 * @throws ValidationException When provider is unsupported or client_id is missing
	 */
	public function build_authorization_url(
		AuthProviderSetting $setting,
		string $client_secret,
		string $redirect_uri,
		string $state,
		string $code_verifier
	): string
	{
		$provider = (string) $setting->get_provider();
		$client_id = (string) ($setting->get_client_id() ?? '');

		if ($client_id === '' || trim($client_secret) === '') {
			throw new ValidationException('OAuth provider client ID and secret are required to enable this method');
		}

		$code_challenge = $this->create_pkce_challenge($code_verifier);

		if ($provider === AuthProvider::GOOGLE) {
			$params = [
				'client_id' => $client_id,
				'redirect_uri' => $redirect_uri,
				'response_type' => 'code',
				'scope' => 'openid email profile',
				'state' => $state,
				'code_challenge' => $code_challenge,
				'code_challenge_method' => 'S256',
				'access_type' => 'online',
				'prompt' => 'select_account',
			];

			return self::GOOGLE_AUTH_URL . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
		}

		if ($provider === AuthProvider::MICROSOFT) {
			$tenant = $this->resolve_microsoft_tenant($setting);
			$params = [
				'client_id' => $client_id,
				'redirect_uri' => $redirect_uri,
				'response_type' => 'code',
				'response_mode' => 'query',
				'scope' => 'openid profile email',
				'state' => $state,
				'code_challenge' => $code_challenge,
				'code_challenge_method' => 'S256',
			];

			return self::MICROSOFT_AUTH_BASE_URL . rawurlencode($tenant) . '/oauth2/v2.0/authorize?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
		}

		throw new ValidationException('Invalid authentication provider');
	}

	/**
	 * Exchange authorization code for tokens and retrieve the verified user profile.
	 *
	 * @param AuthProviderSetting $setting Provider configuration entity
	 * @param string $client_secret Decrypted OAuth client secret
	 * @param string $redirect_uri Callback URI registered with provider
	 * @param string $code Authorization code returned by provider
	 * @param string $code_verifier PKCE code verifier stored in session
	 * @return OAuthUserProfile
	 * @throws ValidationException When provider or credentials are invalid
	 * @throws AppException When token exchange or userinfo request fails
	 */
	public function fetch_user_profile(
		AuthProviderSetting $setting,
		string $client_secret,
		string $redirect_uri,
		string $code,
		string $code_verifier
	): OAuthUserProfile
	{
		$provider = (string) $setting->get_provider();
		$client_id = (string) ($setting->get_client_id() ?? '');

		if ($client_id === '' || trim($client_secret) === '') {
			throw new ValidationException('OAuth provider client ID and secret are required to enable this method');
		}

		if ($provider === AuthProvider::GOOGLE) {
			return $this->fetch_google_profile($setting, $client_id, $client_secret, $redirect_uri, $code, $code_verifier);
		}

		if ($provider === AuthProvider::MICROSOFT) {
			return $this->fetch_microsoft_profile($setting, $client_id, $client_secret, $redirect_uri, $code, $code_verifier);
		}

		throw new ValidationException('Invalid authentication provider');
	}

	/**
	 * Fetch and normalize Google OIDC user profile.
	 *
	 * @param AuthProviderSetting $setting Provider setting
	 * @param string $client_id OAuth client ID
	 * @param string $client_secret OAuth client secret
	 * @param string $redirect_uri Registered callback URI
	 * @param string $code Authorization code
	 * @param string $code_verifier PKCE verifier
	 * @return OAuthUserProfile
	 */
	private function fetch_google_profile(
		AuthProviderSetting $setting,
		string $client_id,
		string $client_secret,
		string $redirect_uri,
		string $code,
		string $code_verifier
	): OAuthUserProfile
	{
		$token_payload = $this->request_json('POST', self::GOOGLE_TOKEN_URL, [
			'code' => $code,
			'client_id' => $client_id,
			'client_secret' => $client_secret,
			'redirect_uri' => $redirect_uri,
			'grant_type' => 'authorization_code',
			'code_verifier' => $code_verifier,
		], [
			'Content-Type: application/x-www-form-urlencoded',
			'Accept: application/json',
		]);

		$access_token = (string) ($token_payload['access_token'] ?? '');
		if ($access_token === '') {
			throw new AppException('Failed to communicate with OAuth provider', 502);
		}

		$userinfo = $this->request_json('GET', self::GOOGLE_USERINFO_URL, null, [
			'Authorization: Bearer ' . $access_token,
			'Accept: application/json',
		]);

		$id_claims = $this->decode_id_token_claims((string) ($token_payload['id_token'] ?? ''));

		$subject = (string) ($userinfo['sub'] ?? ($id_claims['sub'] ?? ''));
		$email = (string) ($userinfo['email'] ?? ($id_claims['email'] ?? ''));
		$name = (string) ($userinfo['name'] ?? ($id_claims['name'] ?? ''));
		$email_verified = (bool) ($userinfo['email_verified'] ?? ($id_claims['email_verified'] ?? false));

		if ($subject === '' || $email === '') {
			throw new UnauthorizedException('OAuth email must be verified by the provider');
		}

		return new OAuthUserProfile(
			$setting->get_provider(),
			$subject,
			new Email($email),
			$name,
			$email_verified
		);
	}

	/**
	 * Fetch and normalize Microsoft Entra ID OIDC user profile.
	 *
	 * @param AuthProviderSetting $setting Provider setting
	 * @param string $client_id OAuth client ID
	 * @param string $client_secret OAuth client secret
	 * @param string $redirect_uri Registered callback URI
	 * @param string $code Authorization code
	 * @param string $code_verifier PKCE verifier
	 * @return OAuthUserProfile
	 */
	private function fetch_microsoft_profile(
		AuthProviderSetting $setting,
		string $client_id,
		string $client_secret,
		string $redirect_uri,
		string $code,
		string $code_verifier
	): OAuthUserProfile
	{
		$tenant = $this->resolve_microsoft_tenant($setting);
		$token_url = self::MICROSOFT_AUTH_BASE_URL . rawurlencode($tenant) . '/oauth2/v2.0/token';

		$token_payload = $this->request_json('POST', $token_url, [
			'client_id' => $client_id,
			'client_secret' => $client_secret,
			'code' => $code,
			'redirect_uri' => $redirect_uri,
			'grant_type' => 'authorization_code',
			'code_verifier' => $code_verifier,
			'scope' => 'openid profile email',
		], [
			'Content-Type: application/x-www-form-urlencoded',
			'Accept: application/json',
		]);

		$access_token = (string) ($token_payload['access_token'] ?? '');
		if ($access_token === '') {
			throw new AppException('Failed to communicate with OAuth provider', 502);
		}

		$userinfo = $this->request_json('GET', self::MICROSOFT_USERINFO_URL, null, [
			'Authorization: Bearer ' . $access_token,
			'Accept: application/json',
		]);

		$id_claims = $this->decode_id_token_claims((string) ($token_payload['id_token'] ?? ''));

		$subject = (string) ($userinfo['sub'] ?? ($id_claims['oid'] ?? ($id_claims['sub'] ?? '')));
		$email = (string) ($userinfo['email'] ?? ($id_claims['email'] ?? ($id_claims['preferred_username'] ?? '')));
		$name = (string) ($userinfo['name'] ?? ($id_claims['name'] ?? ''));

		$email_verified = false;
		if (array_key_exists('email_verified', $userinfo)) {
			$email_verified = (bool) $userinfo['email_verified'];
		} elseif (array_key_exists('email_verified', $id_claims)) {
			$email_verified = (bool) $id_claims['email_verified'];
		} elseif (!empty($id_claims['xms_edov'])) {
			$email_verified = (bool) $id_claims['xms_edov'];
		}

		if ($subject === '' || $email === '') {
			throw new UnauthorizedException('OAuth email must be verified by the provider');
		}

		return new OAuthUserProfile(
			$setting->get_provider(),
			$subject,
			new Email($email),
			$name,
			$email_verified
		);
	}

	/**
	 * Resolve Microsoft Entra tenant identifier defaulting to common.
	 *
	 * @param AuthProviderSetting $setting Provider configuration
	 * @return string
	 */
	private function resolve_microsoft_tenant(AuthProviderSetting $setting): string
	{
		$tenant = trim((string) ($setting->get_tenant_id() ?? ''));
		return $tenant !== '' ? $tenant : 'common';
	}

	/**
	 * Compute RFC 7636 PKCE S256 code challenge from verifier.
	 *
	 * @param string $code_verifier PKCE verifier
	 * @return string Base64url-encoded SHA-256 digest
	 */
	private function create_pkce_challenge(string $code_verifier): string
	{
		return rtrim(strtr(base64_encode(hash('sha256', $code_verifier, true)), '+/', '-_'), '=');
	}

	/**
	 * Decode payload claims from an OIDC JWT id_token without trusting signature-only fields.
	 *
	 * @param string $id_token Raw JWT token
	 * @return array<string, mixed>
	 */
	private function decode_id_token_claims(string $id_token): array
	{
		if (trim($id_token) === '') {
			return [];
		}

		$parts = explode('.', $id_token);
		if (count($parts) < 2) {
			return [];
		}

		$payload_b64 = strtr($parts[1], '-_', '+/');
		$remainder = strlen($payload_b64) % 4;
		if ($remainder > 0) {
			$payload_b64 .= str_repeat('=', 4 - $remainder);
		}

		$decoded_json = base64_decode($payload_b64, true);
		if ($decoded_json === false) {
			return [];
		}

		$claims = json_decode($decoded_json, true);
		return is_array($claims) ? $claims : [];
	}

	/**
	 * Execute an HTTP request via ext-curl (or injected test requester) and parse JSON response.
	 *
	 * @param string $method HTTP method (GET or POST)
	 * @param string $url Target endpoint URL
	 * @param array<string, string>|null $form_params Optional POST form parameters
	 * @param array<int, string> $headers HTTP headers list
	 * @return array<string, mixed>
	 * @throws AppException When communication fails or provider returns non-2xx status
	 */
	private function request_json(string $method, string $url, ?array $form_params, array $headers): array
	{
		$body_payload = $form_params !== null ? http_build_query($form_params, '', '&', PHP_QUERY_RFC3986) : null;

		if ($this->http_requester !== null) {
			$result = ($this->http_requester)($method, $url, $body_payload, $headers);
			$http_code = (int) ($result['status_code'] ?? 0);
			$response_body = (string) ($result['body'] ?? '');
		} else {
			$handle = curl_init($url);
			if ($handle === false) {
				throw new AppException('Failed to communicate with OAuth provider', 502);
			}

			$options = [
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT => $this->timeout_seconds,
				CURLOPT_CONNECTTIMEOUT => min(10, $this->timeout_seconds),
				CURLOPT_HTTPHEADER => $headers,
				CURLOPT_SSL_VERIFYPEER => true,
			];

			if (strtoupper($method) === 'POST') {
				$options[CURLOPT_POST] = true;
				$options[CURLOPT_POSTFIELDS] = $body_payload ?? '';
			}

			curl_setopt_array($handle, $options);
			$raw_response = curl_exec($handle);
			$curl_error = curl_error($handle);
			$http_code = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
			curl_close($handle);

			if ($raw_response === false || $curl_error !== '') {
				throw new AppException('Failed to communicate with OAuth provider', 502);
			}

			$response_body = (string) $raw_response;
		}

		if ($http_code < 200 || $http_code >= 300 || $response_body === '') {
			throw new AppException('Failed to communicate with OAuth provider', 502);
		}

		$decoded = json_decode($response_body, true);
		if (!is_array($decoded)) {
			throw new AppException('Failed to communicate with OAuth provider', 502);
		}

		return $decoded;
	}
}
