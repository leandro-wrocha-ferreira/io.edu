<?php

namespace app\usecases\identity;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\EmailVerificationToken;
use app\domain\identity\ports\EmailTemplateRendererInterface;
use app\domain\identity\ports\MailerInterface;
use app\domain\identity\repositories\EmailVerificationRepositoryInterface;
use app\domain\identity\repositories\RoleRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\EmailMessage;
use app\infrastructure\database\TransactionInterface;
use DateTime;

/**
 * Use case for public student self-registration with email verification.
 */
class RegisterStudentUseCase
{
	private UserRepositoryInterface $user_repository;
	private RoleRepositoryInterface $role_repository;
	private EmailVerificationRepositoryInterface $email_verification_repository;
	private TransactionInterface $transaction;
	private MailerInterface $mailer;
	private EmailTemplateRendererInterface $template_renderer;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param RoleRepositoryInterface $role_repository Role repository
	 * @param EmailVerificationRepositoryInterface $email_verification_repository Email verification repository
	 * @param TransactionInterface $transaction Transaction manager
	 * @param MailerInterface $mailer Transactional mailer
	 * @param EmailTemplateRendererInterface $template_renderer Email HTML template renderer
	 */
	public function __construct(
		UserRepositoryInterface $user_repository,
		RoleRepositoryInterface $role_repository,
		EmailVerificationRepositoryInterface $email_verification_repository,
		TransactionInterface $transaction,
		MailerInterface $mailer,
		EmailTemplateRendererInterface $template_renderer
	)
	{
		$this->user_repository = $user_repository;
		$this->role_repository = $role_repository;
		$this->email_verification_repository = $email_verification_repository;
		$this->transaction = $transaction;
		$this->mailer = $mailer;
		$this->template_renderer = $template_renderer;
	}

	/**
	 * Register a new student account and send verification email.
	 *
	 * @param string $name Student full name
	 * @param string $email Student email address
	 * @param string $password Plain text password
	 * @param string $confirmation_base_url Base URL for email confirmation
	 * @param string $institution_name Institution display name
	 * @return User Created user entity
	 * @throws ValidationException When email is already in use
	 * @throws NotFoundException When the student role does not exist
	 */
	public function execute(
		string $name,
		string $email,
		string $password,
		string $confirmation_base_url,
		string $institution_name = 'IO.EDU'
	): User
	{
		$email_vo = new Email($email);

		$existing = $this->user_repository->find_by_email($email_vo);
		if ($existing !== null) {
			throw new ValidationException('Email is already in use');
		}

		$student_role = $this->role_repository->find_by_slug(RoleSlug::STUDENT);
		if ($student_role === null) {
			throw new NotFoundException('Role not found');
		}

		$plain_token = bin2hex(random_bytes(32));
		$token_hash = hash('sha256', $plain_token);

		/** @var User $saved_user */
		$saved_user = $this->transaction->run(function () use ($name, $email_vo, $password, $student_role, $token_hash): User {
			$user = User::create(
				trim($name),
				$email_vo,
				$password,
				null,
				true,
				null,
				null,
				null,
				RoleSlug::STUDENT,
				[RoleSlug::STUDENT],
				null
			);

			$persisted_user = $this->user_repository->save($user);
			$user_id = (int) $persisted_user->get_id();
			$this->user_repository->sync_user_roles($user_id, [(int) $student_role->get_id()]);
			$persisted_user->set_roles([RoleSlug::STUDENT]);

			$expires_at = (new DateTime())->modify('+24 hours');
			$token = EmailVerificationToken::create($user_id, $token_hash, $expires_at);
			$this->email_verification_repository->create($token);

			return $persisted_user;
		});

		$confirmation_url = rtrim($confirmation_base_url, '/') . '/' . $plain_token;
		$this->send_verification_email($saved_user, $confirmation_url, $institution_name);

		return $saved_user;
	}

	/**
	 * Build and dispatch the email verification message.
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
		]);

		$text_body = "Olá, {$user->get_name()}!\n\n"
			. "Para confirmar seu e-mail na plataforma {$institution_name}, acesse o link abaixo (válido por 24 horas):\n"
			. "{$confirmation_url}\n";

		$message = new EmailMessage(
			$user->get_email(),
			$user->get_name(),
			"Confirme seu e-mail — {$institution_name}",
			$html_body,
			$text_body
		);

		$this->mailer->send($message);
	}
}
