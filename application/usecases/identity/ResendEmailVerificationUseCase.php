<?php

namespace app\usecases\identity;

use app\domain\exceptions\ValidationException;
use app\domain\identity\EmailVerificationToken;
use app\domain\identity\ports\EmailTemplateRendererInterface;
use app\domain\identity\ports\MailerInterface;
use app\domain\identity\repositories\EmailVerificationRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\EmailMessage;
use app\infrastructure\database\TransactionInterface;
use DateTime;

/**
 * Use case for resending an email verification link with anti-enumeration and cooldown.
 */
class ResendEmailVerificationUseCase
{
	private const COOLDOWN_SECONDS = 60;

	private UserRepositoryInterface $user_repository;
	private EmailVerificationRepositoryInterface $email_verification_repository;
	private TransactionInterface $transaction;
	private MailerInterface $mailer;
	private EmailTemplateRendererInterface $template_renderer;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param EmailVerificationRepositoryInterface $email_verification_repository Email verification repository
	 * @param TransactionInterface $transaction Transaction manager
	 * @param MailerInterface $mailer Transactional mailer
	 * @param EmailTemplateRendererInterface $template_renderer Email HTML template renderer
	 */
	public function __construct(
		UserRepositoryInterface $user_repository,
		EmailVerificationRepositoryInterface $email_verification_repository,
		TransactionInterface $transaction,
		MailerInterface $mailer,
		EmailTemplateRendererInterface $template_renderer
	)
	{
		$this->user_repository = $user_repository;
		$this->email_verification_repository = $email_verification_repository;
		$this->transaction = $transaction;
		$this->mailer = $mailer;
		$this->template_renderer = $template_renderer;
	}

	/**
	 * Resend email verification link if the user exists, is active, and is unverified.
	 *
	 * @param string $email User email address
	 * @param string $confirmation_base_url Base URL for email confirmation
	 * @param string $institution_name Institution display name
	 * @return void
	 * @throws ValidationException When cooldown window has not elapsed
	 */
	public function execute(
		string $email,
		string $confirmation_base_url,
		string $institution_name = 'IO.EDU'
	): void
	{
		$email_vo = new Email($email);
		$user = $this->user_repository->find_by_email($email_vo);

		if ($user === null || $user->is_deleted() || !$user->is_active() || $user->is_email_verified()) {
			return;
		}

		$user_id = (int) $user->get_id();
		$latest_token = $this->email_verification_repository->find_latest_pending_by_user_id($user_id);

		if ($latest_token !== null && $latest_token->get_created_at() !== null) {
			$elapsed = (new DateTime())->getTimestamp() - $latest_token->get_created_at()->getTimestamp();
			if ($elapsed < self::COOLDOWN_SECONDS) {
				throw new ValidationException('Please wait before requesting another verification email');
			}
		}

		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);

		$this->transaction->run(function () use ($user_id, $token_hash): void {
			$now = new DateTime();
			$this->email_verification_repository->invalidate_pending_by_user_id($user_id, $now);

			$expires_at = (new DateTime())->modify('+24 hours');
			$token = EmailVerificationToken::create($user_id, $token_hash, $expires_at);
			$this->email_verification_repository->create($token);
		});

		$confirmation_url = rtrim($confirmation_base_url, '/') . '/' . $plain_token;
		$this->send_verification_email($user, $confirmation_url, $institution_name);
	}

	/**
	 * Build and dispatch the verification email message.
	 *
	 * @param User $user Target user
	 * @param string $confirmation_url Absolute confirmation URL
	 * @param string $institution_name Institution display name
	 * @return void
	 */
	private function send_verification_email(User $user, string $confirmation_url, string $institution_name): void
	{
		$html_body = $this->template_renderer->render('confirm_email', [
			'institution_name' => $institution_name,
			'user_name' => $user->get_name(),
			'confirmation_url' => $confirmation_url,
			'intro_message' => 'Você solicitou um novo link de confirmação de e-mail. Clique no botão abaixo para ativar seu acesso:',
		]);

		$text_body = "Olá, {$user->get_name()}!\n\n"
			. "Você solicitou um novo link de confirmação de e-mail na plataforma {$institution_name}. Acesse:\n"
			. "{$confirmation_url}\n";

		$message = new EmailMessage(
			$user->get_email(),
			$user->get_name(),
			"Novo link de confirmação — {$institution_name}",
			$html_body,
			$text_body
		);

		$this->mailer->send($message);
	}
}
