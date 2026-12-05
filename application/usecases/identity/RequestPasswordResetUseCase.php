<?php

namespace app\usecases\identity;

use app\domain\identity\PasswordResetToken;
use app\domain\identity\ports\EmailTemplateRendererInterface;
use app\domain\identity\ports\MailerInterface;
use app\domain\identity\repositories\PasswordResetTokenRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\EmailMessage;
use DateTime;

/**
 * Use case for requesting a password reset email with anti-enumeration.
 */
class RequestPasswordResetUseCase
{
	private UserRepositoryInterface $user_repository;
	private PasswordResetTokenRepositoryInterface $token_repository;
	private MailerInterface $mailer;
	private EmailTemplateRendererInterface $template_renderer;
	private int $expiration_minutes;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param PasswordResetTokenRepositoryInterface $token_repository Password reset token repository
	 * @param MailerInterface $mailer Transactional mailer
	 * @param EmailTemplateRendererInterface $template_renderer Email template renderer
	 * @param int $expiration_minutes Token lifetime in minutes
	 */
	public function __construct(
		UserRepositoryInterface $user_repository,
		PasswordResetTokenRepositoryInterface $token_repository,
		MailerInterface $mailer,
		EmailTemplateRendererInterface $template_renderer,
		int $expiration_minutes = 60
	)
	{
		$this->user_repository = $user_repository;
		$this->token_repository = $token_repository;
		$this->mailer = $mailer;
		$this->template_renderer = $template_renderer;
		$this->expiration_minutes = $expiration_minutes > 0 ? $expiration_minutes : 60;
	}

	/**
	 * Process a password reset request neutrally.
	 *
	 * Only generates a token and sends an email when the user exists,
	 * is active, and has not been soft-deleted.
	 *
	 * @param string $email User email address
	 * @param string $reset_base_url Base URL for password reset form
	 * @param string $institution_name Institution display name
	 * @return void
	 */
	public function execute(
		string $email,
		string $reset_base_url,
		string $institution_name = 'IO.EDU'
	): void
	{
		$email_vo = new Email($email);
		$user = $this->user_repository->find_by_email($email_vo);

		if ($user === null || $user->is_deleted() || !$user->is_active()) {
			return;
		}

		$user_id = (int) $user->get_id();
		$this->token_repository->invalidate_pending_by_user_id($user_id);

		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);
		$expires_at = (new DateTime())->modify('+' . $this->expiration_minutes . ' minutes');

		$token = PasswordResetToken::create($user_id, $token_hash, $expires_at);
		$this->token_repository->create($token);

		$reset_url = rtrim($reset_base_url, '/') . '/' . $plain_token;
		$this->send_reset_email($user, $reset_url, $institution_name);
	}

	/**
	 * Render and dispatch the password reset email message.
	 *
	 * @param User $user Target user
	 * @param string $reset_url Absolute password reset URL
	 * @param string $institution_name Institution display name
	 * @return void
	 */
	private function send_reset_email(User $user, string $reset_url, string $institution_name): void
	{
		$html_body = $this->template_renderer->render('password_reset', [
			'institution_name' => $institution_name,
			'user_name' => $user->get_name(),
			'reset_url' => $reset_url,
			'expiration_minutes' => $this->expiration_minutes,
		]);

		$text_body = "Olá, {$user->get_name()}!\n\n"
			. "Recebemos uma solicitação para redefinir sua senha na plataforma {$institution_name}.\n"
			. "Acesse o link abaixo para criar uma nova senha (válido por {$this->expiration_minutes} minutos):\n"
			. "{$reset_url}\n\n"
			. "Se você não solicitou esta alteração, ignore este e-mail.\n";

		$message = new EmailMessage(
			$user->get_email(),
			$user->get_name(),
			"Redefinição de senha — {$institution_name}",
			$html_body,
			$text_body
		);

		$this->mailer->send($message);
	}
}
