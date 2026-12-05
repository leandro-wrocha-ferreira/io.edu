<?php

namespace app\domain\identity\services;

use app\domain\identity\AuthProviderSetting;
use app\domain\identity\value_objects\OAuthUserProfile;

/**
 * Contract for OAuth2 / OIDC provider communication (Authorization URL & Token/Profile exchange).
 */
interface OAuthProviderClientInterface
{
	/**
	 * Build the provider authorization redirect URL using state and PKCE S256 challenge.
	 *
	 * @param AuthProviderSetting $setting Provider configuration entity
	 * @param string $client_secret Decrypted OAuth client secret
	 * @param string $redirect_uri Callback URI registered with provider
	 * @param string $state Random CSRF protection state
	 * @param string $code_verifier PKCE code verifier
	 * @return string External authorization URL
	 */
	public function build_authorization_url(
		AuthProviderSetting $setting,
		string $client_secret,
		string $redirect_uri,
		string $state,
		string $code_verifier
	): string;

	/**
	 * Exchange authorization code for tokens and retrieve the verified user profile.
	 *
	 * @param AuthProviderSetting $setting Provider configuration entity
	 * @param string $client_secret Decrypted OAuth client secret
	 * @param string $redirect_uri Callback URI registered with provider
	 * @param string $code Authorization code returned by provider
	 * @param string $code_verifier PKCE code verifier stored in session
	 * @return OAuthUserProfile Authenticated external profile
	 */
	public function fetch_user_profile(
		AuthProviderSetting $setting,
		string $client_secret,
		string $redirect_uri,
		string $code,
		string $code_verifier
	): OAuthUserProfile;
}
