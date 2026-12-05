<?php

namespace app\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\MagicLinkToken;
use app\domain\identity\ports\EmailTemplateRendererInterface;
use app\domain\identity\ports\MailerInterface;
use app\domain\identity\repositories\AuthProviderSettingRepositoryInterface;
use app\domain\identity\repositories\MagicLinkTokenRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\EmailMessage;
use DateTime;
use Throwable;

/**
 * Use case for requesting a one-time magic link authentication email.
 */
class RequestMagicLinkUseCase
{
	private const RESEND_COOLDOWN_SECONDS = 60;

	private AuthProviderSettingRepositoryInterface $auth_provider_repository;
	private MagicLinkTokenRepositoryInterface $magic_link_repository;
	private UserRepositoryInterface $user_repository;
	private MailerInterface $mailer;
	private EmailTemplateRendererInterface $template_renderer;

	/**
	 * Constructor.
	 *
	 * @param AuthProviderSettingRepositoryInterface $auth_provider_repository Auth provider settings repository
	 * @param MagicLinkTokenRepositoryInterface $magic_link_repository Magic link token repository
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param MailerInterface $mailer Unified transactional mailer port
	 * @param EmailTemplateRendererInterface $template_renderer Email template renderer port
	 */
	public function __construct(
		AuthProviderSettingRepositoryInterface $auth_provider_repository,
		MagicLinkTokenRepositoryInterface $magic_link_repository,
		UserRepositoryInterface $user_repository,
		MailerInterface $mailer,
		EmailTemplateRendererInterface $template_renderer
	)
	{
		$this->auth_provider_repository = $auth_provider_repository;
		$this->magic_link_repository = $magic_link_repository;
		$this->user_repository = $user_repository;
		$this->mailer = $mailer;
		$this->template_renderer = $template_renderer;
	}

	/**
	 * Generate a magic link token and enqueue the login email when eligible.
	 *
	 * @param string $email Target user email address
	 * @param string $magic_link_base_url Base URL for magic link verification
	 * @param string $institution_name Institution display name
	 * @param string|null $requested_ip Requester IP address
	 * @param string|null $user_agent Requester User-Agent
	 * @return void
	 * @throws ForbiddenException When magic_link authentication is disabled
	 * @throws ValidationException When cooldown is active or email queuing fails
	 */
	public function execute(
		string $email,
		string $magic_link_base_url,
		string $institution_name = 'IO.EDU',
		?string $requested_ip = null,
		?string $user_agent = null
	): void
	{
		$setting = $this->auth_provider_repository->find_by_provider(AuthProvider::MAGIC_LINK);
		if ($setting === null || !$setting->is_enabled()) {
			throw new ForbiddenException('Authentication method is disabled');
		}

		$email_vo = new Email($email);
		$normalized_email = (string) $email_vo;

		$latest_token = $this->magic_link_repository->find_latest_by_email($normalized_email);
		if ($latest_token !== null && $latest_token->get_created_at() !== null) {
			$elapsed = (new DateTime())->getTimestamp() - $latest_token->get_created_at()->getTimestamp();
			if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
				throw new ValidationException('Too many magic link requests. Please wait before trying again');
			}
		}

		$user = $this->user_repository->find_by_email($email_vo);
		if ($user === null) {
			if (!$setting->allows_auto_register()) {
				return;
			}
			$recipient_name = $this->derive_display_name_from_email($normalized_email);
		} else {
			if ($user->is_deleted() || !$user->is_active() || empty($user->get_roles())) {
				return;
			}
			$recipient_name = $user->get_name();
		}

		$this->magic_link_repository->invalidate_active_by_email($normalized_email);

		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);
		$ttl_minutes = $setting->get_magic_link_ttl_minutes();
		$expires_at = (new DateTime())->modify('+' . $ttl_minutes . ' minutes');

		$token = MagicLinkToken::create(
			$email_vo,
			$token_hash,
			$expires_at,
			null,
			null,
			$requested_ip,
			$user_agent
		);
		$this->magic_link_repository->save($token);

		$magic_link_url = rtrim($magic_link_base_url, '/') . '/' . $plain_token;
		$this->dispatch_email($email_vo, $recipient_name, $magic_link_url, $ttl_minutes, $institution_name);
	}

	/**
	 * Render and enqueue the magic link login email.
	 *
	 * @param Email $recipient_email Recipient email
	 * @param string $recipient_name Recipient name
	 * @param string $magic_link_url Verification URL with plain token
	 * @param int $ttl_minutes Expiration window in minutes
	 * @param string $institution_name Institution display name
	 * @return void
	 * @throws ValidationException When mail dispatch fails
	 */
	private function dispatch_email(
		Email $recipient_email,
		string $recipient_name,
		string $magic_link_url,
		int $ttl_minutes,
		string $institution_name
	): void
	{
		try {
			$html_body = $this->template_renderer->render('magic_link', [
				'institution_name' => $institution_name,
				'user_name' => $recipient_name,
				'magic_link_url' => $magic_link_url,
				'ttl_minutes' => $ttl_minutes,
			]);

			$text_body = "Olá, {$recipient_name}!\n\n"
				. "Use o link abaixo para acessar sua conta na plataforma {$institution_name} (válido por {$ttl_minutes} minutos, uso único):\n"
				. "{$magic_link_url}\n\n"
				. "Se você não solicitou este acesso, ignore este e-mail.\n";

			$message = new EmailMessage(
				$recipient_email,
				$recipient_name,
				"Seu link de acesso rápido — {$institution_name}",
				$html_body,
				$text_body
			);

			$this->mailer->send($message);
		} catch (Throwable $exception) {
			throw new ValidationException('Failed to send magic link email', [], $exception);
		}
	}

	/**
	 * Derive a readable fallback name from an email local part.
	 *
	 * @param string $email Email address
	 * @return string
	 */
	private function derive_display_name_from_email(string $email): string
	{
		$local_part = explode('@', $email)[0] ?? '';
		$cleaned = trim(str_replace(['.', '_', '-'], ' ', $local_part));
		return $cleaned !== '' ? ucwords($cleaned) : 'Estudante';
	}
}
