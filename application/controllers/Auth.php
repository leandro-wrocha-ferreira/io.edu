<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\UnauthorizedException;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\ports\MailerInterface;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\factories\LibraryFactory;
use app\factories\ModelFactory;
use app\infrastructure\mail\Ci3EmailTemplateRenderer;
use app\infrastructure\mail\QueuedMailerAdapter;
use app\infrastructure\queue\MysqlQueueAdapter;
use app\usecases\identity\AuthenticateUserUseCase;
use app\usecases\identity\AuthenticateWithMagicLinkUseCase;
use app\usecases\identity\CompleteOAuthLoginUseCase;
use app\usecases\identity\ConfirmEmailUseCase;
use app\usecases\identity\GetEnabledAuthMethodsUseCase;
use app\usecases\identity\InitiateOAuthLoginUseCase;
use app\usecases\identity\ListUserRolesUseCase;
use app\usecases\identity\RegisterStudentUseCase;
use app\usecases\identity\RequestMagicLinkUseCase;
use app\usecases\identity\RequestPasswordResetUseCase;
use app\usecases\identity\ResendEmailVerificationUseCase;
use app\usecases\identity\ResetPasswordUseCase;
use app\usecases\identity\SelectUserRoleUseCase;
use app\usecases\identity\ValidatePasswordResetTokenUseCase;

/**
 * Authentication Controller
 *
 * Handles user login (password, OAuth2/OIDC, magic link), multi-role context selection,
 * role switching, registration, password reset, and logout.
 */
class Auth extends MY_Controller
{
	private bool $token_validation_failed = false;
	private bool $magic_link_validation_failed = false;

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Display login form or process password login submission.
	 *
	 * @return void
	 */
	public function login()
	{
		$redirect_param = $this->input->get('redirect');
		if (is_string($redirect_param) && $this->_is_safe_internal_redirect($redirect_param)) {
			$this->session->set_userdata('intended_url', ltrim($redirect_param, '/'));
		}

		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		$auth_provider_model = ModelFactory::make('auth_provider_setting_model');

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');
			$this->form_validation->set_rules('password', 'Password', 'required');

			if ($this->form_validation->run() === TRUE) {
				$email = (string) $this->input->post('email');
				$password = (string) $this->input->post('password');

				$auth_use_case = new AuthenticateUserUseCase(
					ModelFactory::make('user_model'),
					$auth_provider_model
				);
				$user = $auth_use_case->execute($email, $password);

				$this->_complete_authentication($user);
			}
		}

		$methods_use_case = new GetEnabledAuthMethodsUseCase($auth_provider_model);

		$data = [
			'page_name' => 'auth/login_form',
			'title' => 'Entrar — ' . get_institution_name(),
			'enabled_auth_methods' => $methods_use_case->execute(),
			'page_js' => ['auth/login.js'],
		];

		$this->load->view('layout/auth', $data);
	}

	/**
	 * Initiate OAuth 2.0 / OIDC login redirect for the given provider.
	 *
	 * @param string $provider OAuth provider slug ('google' or 'microsoft')
	 * @return void
	 */
	public function oauth_redirect(string $provider = '')
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		$normalized_provider = strtolower(trim($provider));
		$redirect_uri = base_url('entrar/oauth/callback/' . $normalized_provider);

		$use_case = new InitiateOAuthLoginUseCase(
			ModelFactory::make('auth_provider_setting_model'),
			LibraryFactory::make('oauth_client_library'),
			LibraryFactory::make('credential_encryption_library')
		);

		$oauth_data = $use_case->execute($normalized_provider, $redirect_uri);

		$this->session->set_userdata([
			'oauth_state' => $oauth_data['state'],
			'oauth_code_verifier' => $oauth_data['code_verifier'],
			'oauth_provider' => $oauth_data['provider'],
		]);

		redirect($oauth_data['authorization_url']);
	}

	/**
	 * Process OAuth 2.0 / OIDC callback response and authenticate user.
	 *
	 * @param string $provider OAuth provider slug ('google' or 'microsoft')
	 * @return void
	 */
	public function oauth_callback(string $provider = '')
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		$normalized_provider = strtolower(trim($provider));
		$expected_state = $this->session->userdata('oauth_state');
		$code_verifier = $this->session->userdata('oauth_code_verifier');
		$expected_provider = $this->session->userdata('oauth_provider');

		$this->session->unset_userdata(['oauth_state', 'oauth_code_verifier', 'oauth_provider']);

		$provider_error = $this->input->get('error');
		if (is_string($provider_error) && trim($provider_error) !== '') {
			throw new UnauthorizedException('Invalid or expired OAuth state');
		}

		$code = (string) ($this->input->get('code') ?? '');
		$state = (string) ($this->input->get('state') ?? '');
		$redirect_uri = base_url('entrar/oauth/callback/' . $normalized_provider);

		$use_case = new CompleteOAuthLoginUseCase(
			ModelFactory::make('auth_provider_setting_model'),
			LibraryFactory::make('oauth_client_library'),
			LibraryFactory::make('credential_encryption_library'),
			ModelFactory::make('user_model'),
			ModelFactory::make('role_model'),
			ModelFactory::make('user_social_identity_model'),
			ModelFactory::make('transaction_model')
		);

		$user = $use_case->execute(
			$normalized_provider,
			$code,
			$state,
			is_string($expected_state) ? $expected_state : null,
			is_string($expected_provider) ? $expected_provider : null,
			is_string($code_verifier) ? $code_verifier : null,
			$redirect_uri
		);

		$this->_complete_authentication($user);
	}

	/**
	 * Display magic link request form or enqueue a one-time login link email.
	 *
	 * @return void
	 */
	public function request_magic_link()
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		$auth_provider_model = ModelFactory::make('auth_provider_setting_model');

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('email', 'E-mail', 'required|trim|valid_email|max_length[255]');

			if ($this->form_validation->run() === TRUE) {
				$use_case = new RequestMagicLinkUseCase(
					$auth_provider_model,
					ModelFactory::make('magic_link_token_model'),
					ModelFactory::make('user_model'),
					$this->_make_mailer(),
					new Ci3EmailTemplateRenderer()
				);

				$use_case->execute(
					(string) $this->input->post('email'),
					base_url('entrar/link-magico'),
					get_institution_name(),
					(string) $this->input->ip_address(),
					substr((string) $this->input->user_agent(), 0, 255)
				);

				$this->session->set_flashdata(
					'success',
					'Se o e-mail informado estiver apto para acesso, enviaremos um link mágico em instantes.'
				);
				redirect('entrar');
			}
		}

		$methods_use_case = new GetEnabledAuthMethodsUseCase($auth_provider_model);
		$enabled_methods = $methods_use_case->execute();
		if (empty($enabled_methods[AuthProvider::MAGIC_LINK])) {
			throw new ForbiddenException('Authentication method is disabled');
		}

		$data = [
			'page_name' => 'auth/magic_link_form',
			'title' => 'Entrar com Link Mágico — ' . get_institution_name(),
		];

		$this->load->view('layout/auth', $data);
	}

	/**
	 * Verify a one-time magic link token and authenticate the user.
	 *
	 * @param string $token Plain hexadecimal token from URL segment
	 * @return void
	 */
	public function verify_magic_link(string $token = '')
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		$resolved_token = trim($token) !== '' ? $token : (string) ($this->input->get('token') ?? '');

		$this->magic_link_validation_failed = true;
		$use_case = new AuthenticateWithMagicLinkUseCase(
			ModelFactory::make('auth_provider_setting_model'),
			ModelFactory::make('magic_link_token_model'),
			ModelFactory::make('user_model'),
			ModelFactory::make('role_model'),
			ModelFactory::make('transaction_model')
		);

		$user = $use_case->execute($resolved_token);
		$this->magic_link_validation_failed = false;

		$this->_complete_authentication($user);
	}

	/**
	 * Display role context selection screen or confirm selected role on POST.
	 *
	 * @return void
	 */
	public function select_role()
	{
		$target_user_id = (int) ($this->session->userdata('pending_user_id') ?: $this->session->userdata('user_id'));
		if ($target_user_id <= 0) {
			redirect('entrar');
		}

		$user_model = ModelFactory::make('user_model');
		$role_model = ModelFactory::make('role_model');
		$list_roles_use_case = new ListUserRolesUseCase($user_model, $role_model);

		$this->form_validation->set_rules('role_slug', 'Perfil', 'required|trim');

		if ($this->input->method() === 'post' && $this->form_validation->run() === TRUE) {
			$selected_role = (string) $this->input->post('role_slug');
			$select_use_case = new SelectUserRoleUseCase($user_model);
			$user = $select_use_case->execute($target_user_id, $selected_role);
			$roles = $list_roles_use_case->execute($target_user_id);

			$this->_establish_session($user, $selected_role, $roles);
			$this->_redirect_by_role();
		}

		$roles = $list_roles_use_case->execute($target_user_id);

		$data = [
			'page_name' => 'auth/select_role',
			'title' => 'Selecionar Perfil — ' . get_institution_name(),
			'roles' => $roles,
		];

		$this->load->view('layout/auth', $data);
	}

	/**
	 * Switch active role context for an already authenticated user.
	 *
	 * @return void
	 */
	public function switch_role()
	{
		if (!$this->session->userdata('logged_in')) {
			redirect('entrar');
		}

		$this->form_validation->set_rules('role_slug', 'Perfil', 'required|trim');

		if ($this->input->method() === 'post' && $this->form_validation->run() === TRUE) {
			$user_id = (int) $this->session->userdata('user_id');
			$selected_role = (string) $this->input->post('role_slug');

			$user_model = ModelFactory::make('user_model');
			$role_model = ModelFactory::make('role_model');

			$select_use_case = new SelectUserRoleUseCase($user_model);
			$user = $select_use_case->execute($user_id, $selected_role);

			$list_roles_use_case = new ListUserRolesUseCase($user_model, $role_model);
			$roles = $list_roles_use_case->execute($user_id);

			$this->_establish_session($user, $selected_role, $roles);
		}

		$this->_redirect_by_role();
	}

	/**
	 * Display public student registration form or process registration submission.
	 *
	 * @return void
	 */
	public function register()
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('name', 'Nome completo', 'required|trim|min_length[3]|max_length[100]');
			$this->form_validation->set_rules('email', 'E-mail', 'required|trim|valid_email|max_length[255]');
			$this->form_validation->set_rules('password', 'Senha', 'required|min_length[8]|max_length[72]');
			$this->form_validation->set_rules('password_confirm', 'Confirmar senha', 'required|matches[password]');

			if ($this->form_validation->run() === TRUE) {
				$use_case = new RegisterStudentUseCase(
					ModelFactory::make('user_model'),
					ModelFactory::make('role_model'),
					ModelFactory::make('user_email_verification_model'),
					ModelFactory::make('transaction_model'),
					$this->_make_mailer(),
					new Ci3EmailTemplateRenderer()
				);

				$use_case->execute(
					(string) $this->input->post('name'),
					(string) $this->input->post('email'),
					(string) $this->input->post('password'),
					base_url('confirmar-email'),
					get_institution_name()
				);

				$this->session->set_flashdata(
					'success',
					'Cadastro realizado com sucesso! Enviamos um link de confirmação para o seu e-mail.'
				);
				redirect('entrar');
			}
		}

		$data = [
			'page_name' => 'auth/register_form',
			'title' => 'Criar Conta — ' . get_institution_name(),
		];

		$this->load->view('layout/auth', $data);
	}

	/**
	 * Confirm a user's email address from a verification token.
	 *
	 * @param string $token Plain hexadecimal verification token
	 * @return void
	 */
	public function confirm_email(string $token = '')
	{
		$use_case = new ConfirmEmailUseCase(
			ModelFactory::make('user_model'),
			ModelFactory::make('user_email_verification_model'),
			ModelFactory::make('transaction_model')
		);

		$use_case->execute($token);

		$this->session->set_flashdata(
			'success',
			'E-mail confirmado com sucesso! Agora você já pode acessar sua conta.'
		);
		redirect('entrar');
	}

	/**
	 * Display resend email verification form or enqueue a new confirmation link.
	 *
	 * @return void
	 */
	public function resend_confirmation()
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('email', 'E-mail', 'required|trim|valid_email|max_length[255]');

			if ($this->form_validation->run() === TRUE) {
				$use_case = new ResendEmailVerificationUseCase(
					ModelFactory::make('user_model'),
					ModelFactory::make('user_email_verification_model'),
					ModelFactory::make('transaction_model'),
					$this->_make_mailer(),
					new Ci3EmailTemplateRenderer()
				);

				$use_case->execute(
					(string) $this->input->post('email'),
					base_url('confirmar-email'),
					get_institution_name()
				);

				$this->session->set_flashdata(
					'success',
					'Se o e-mail estiver cadastrado e pendente de confirmação, enviaremos um novo link em instantes.'
				);
				redirect('entrar');
			}
		}

		$data = [
			'page_name' => 'auth/resend_confirmation_form',
			'title' => 'Reenviar Confirmação — ' . get_institution_name(),
		];

		$this->load->view('layout/auth', $data);
	}

	/**
	 * Display forgot password form or process reset email request.
	 *
	 * Always returns a neutral success message for syntactically valid emails
	 * to prevent account enumeration.
	 *
	 * @return void
	 */
	public function forgot_password()
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('email', 'E-mail', 'required|trim|valid_email|max_length[255]');

			if ($this->form_validation->run() === TRUE) {
				$expiration_minutes = (int) ($this->config->item('password_reset_expiration_minutes') ?: 60);
				$use_case = new RequestPasswordResetUseCase(
					ModelFactory::make('user_model'),
					ModelFactory::make('password_reset_token_model'),
					$this->_make_mailer(),
					new Ci3EmailTemplateRenderer(),
					$expiration_minutes
				);

				$use_case->execute(
					(string) $this->input->post('email'),
					base_url('redefinir-senha'),
					get_institution_name()
				);

				$this->session->set_flashdata(
					'success',
					'Se o e-mail informado estiver cadastrado e ativo, você receberá as instruções para redefinir sua senha em instantes.'
				);
				redirect('esqueci-minha-senha');
			}
		}

		$data = [
			'page_name' => 'auth/forgot_password_form',
			'title' => 'Esqueceu sua senha? — ' . get_institution_name(),
		];

		$this->load->view('layout/auth', $data);
	}

	/**
	 * Display password reset form or process new password submission.
	 *
	 * @param string $token Plain password reset token from URL
	 * @return void
	 */
	public function reset_password(string $token = '')
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		$user_model = ModelFactory::make('user_model');
		$token_model = ModelFactory::make('password_reset_token_model');

		$this->token_validation_failed = true;
		$validate_use_case = new ValidatePasswordResetTokenUseCase($token_model, $user_model);
		$validate_use_case->execute($token);
		$this->token_validation_failed = false;

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('password', 'Nova senha', 'required');
			$this->form_validation->set_rules('password_confirmation', 'Confirmar nova senha', 'required|matches[password]');

			if ($this->form_validation->run() === TRUE) {
				$reset_use_case = new ResetPasswordUseCase(
					$token_model,
					$user_model,
					ModelFactory::make('transaction_model')
				);
				$reset_use_case->execute(
					$token,
					(string) $this->input->post('password'),
					(string) $this->input->post('password_confirmation')
				);

				$this->session->set_flashdata(
					'success',
					'Sua senha foi redefinida com sucesso. Faça login com sua nova senha.'
				);
				redirect('entrar');
			}
		}

		$data = [
			'page_name' => 'auth/reset_password_form',
			'title' => 'Redefinir Senha — ' . get_institution_name(),
			'token' => $token,
		];

		$this->load->view('layout/auth', $data);
	}

	/**
	 * Log out the current user.
	 *
	 * Destroys the session and redirects to the login page.
	 *
	 * @return void
	 */
	public function logout()
	{
		$this->session->sess_destroy();
		redirect('entrar');
	}

	/**
	 * Converge all authentication flows (password, OAuth2, magic link) into IOEDU-0009 role selection.
	 *
	 * @param User $user Authenticated user entity
	 * @return void
	 */
	private function _complete_authentication(User $user): void
	{
		if ($user->has_multiple_roles()) {
			$this->session->set_userdata([
				'pending_role_selection' => TRUE,
				'pending_user_id' => $user->get_id(),
			]);
			redirect('entrar/selecionar-perfil');
		}

		$list_roles_use_case = new ListUserRolesUseCase(
			ModelFactory::make('user_model'),
			ModelFactory::make('role_model')
		);
		$roles = $list_roles_use_case->execute((int) $user->get_id());

		$this->_establish_session($user, (string) $user->get_role(), $roles);
		$this->_redirect_by_role();
	}

	/**
	 * Persist authenticated session state with active role and available roles.
	 *
	 * @param User $user Authenticated user entity
	 * @param string $active_role Active role slug
	 * @param array<Role> $roles All assigned Role entities
	 * @return void
	 */
	private function _establish_session(User $user, string $active_role, array $roles): void
	{
		$session_roles = [];
		foreach ($roles as $role) {
			$session_roles[] = [
				'slug' => $role->get_slug(),
				'name' => $role->get_name(),
			];
		}

		$this->session->unset_userdata(['pending_role_selection', 'pending_user_id']);
		$this->session->set_userdata([
			'user_id' => $user->get_id(),
			'user_name' => $user->get_name(),
			'user_email' => (string) $user->get_email(),
			'user_role' => $active_role,
			'user_roles' => $session_roles,
			'is_admin' => $active_role === RoleSlug::ADMIN,
			'logged_in' => TRUE,
		]);
	}

	/**
	 * Redirect user to their intended URL (if safe) or active role panel.
	 *
	 * @return void
	 */
	private function _redirect_by_role(): void
	{
		$intended = $this->session->userdata('intended_url');
		if (is_string($intended) && $this->_is_safe_internal_redirect($intended)) {
			$this->session->unset_userdata('intended_url');
			redirect(ltrim($intended, '/'));
		}

		$role = $this->session->userdata('user_role');
		if ($role === RoleSlug::STUDENT) {
			redirect('aluno/painel');
		}

		redirect('admin/painel');
	}

	/**
	 * Check whether a redirect target is a safe internal relative path.
	 *
	 * @param string $path Target path
	 * @return bool
	 */
	private function _is_safe_internal_redirect(string $path): bool
	{
		$trimmed = trim($path);
		if ($trimmed === '' || str_contains($trimmed, '://') || str_starts_with($trimmed, '//')) {
			return false;
		}

		return preg_match('/^[a-zA-Z0-9\/_-]+$/', $trimmed) === 1;
	}

	/**
	 * Build queued mailer adapter for asynchronous transactional emails.
	 *
	 * @return MailerInterface
	 */
	private function _make_mailer(): MailerInterface
	{
		return new QueuedMailerAdapter(
			new MysqlQueueAdapter(ModelFactory::make('job_model'))
		);
	}

	/**
	 * Fallback redirect URL for auth exceptions when HTTP_REFERER is absent or external.
	 *
	 * @return string
	 */
	protected function get_redirect_back_url(): string
	{
		$referer = $this->input->server('HTTP_REFERER');
		if (!is_string($referer) || trim($referer) === '') {
			return site_url('entrar');
		}

		$trimmed = trim($referer);
		if (preg_match('/[\r\n]/', $trimmed) === 1) {
			return site_url('entrar');
		}

		$referer_parts = parse_url($trimmed);
		if (!is_array($referer_parts)) {
			return site_url('entrar');
		}

		if (!isset($referer_parts['host'])) {
			if (!$this->_is_safe_internal_redirect($trimmed)) {
				return site_url('entrar');
			}

			if ($this->token_validation_failed && str_contains($trimmed, 'redefinir-senha')) {
				return site_url('esqueci-minha-senha');
			}

			if ($this->magic_link_validation_failed && str_contains($trimmed, 'entrar/link-magico')) {
				return site_url('entrar');
			}

			return $trimmed;
		}

		$scheme = strtolower((string) ($referer_parts['scheme'] ?? ''));
		if (!in_array($scheme, ['http', 'https'], true)) {
			return site_url('entrar');
		}

		$base_host = strtolower((string) parse_url(base_url(), PHP_URL_HOST));
		$referer_host = strtolower($referer_parts['host']);

		if ($base_host === '' || $referer_host !== $base_host) {
			return site_url('entrar');
		}

		$referer_path = (string) ($referer_parts['path'] ?? '');
		if ($this->token_validation_failed && str_contains($referer_path, 'redefinir-senha')) {
			return site_url('esqueci-minha-senha');
		}

		if ($this->magic_link_validation_failed && str_contains($referer_path, 'entrar/link-magico')) {
			return site_url('entrar');
		}

		return $trimmed;
	}
}
