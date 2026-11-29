<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\identity\constants\RoleSlug;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\factories\ModelFactory;
use app\usecases\identity\AuthenticateUserUseCase;
use app\usecases\identity\ListUserRolesUseCase;
use app\usecases\identity\SelectUserRoleUseCase;

/**
 * Authentication Controller
 *
 * Handles user login, multi-role context selection, role switching,
 * logout, and role-based redirection.
 */
class Auth extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Display login form or process login submission.
	 *
	 * If user is already logged in, redirects to their panel.
	 * On POST, validates credentials via AuthenticateUserUseCase.
	 * Users with a single role are authenticated directly; users with multiple
	 * roles are redirected to context selection.
	 *
	 * @return void
	 */
	public function login()
	{
		if ($this->session->userdata('logged_in')) {
			$this->_redirect_by_role();
		}

		$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');
		$this->form_validation->set_rules('password', 'Password', 'required');

		if ($this->form_validation->run() === TRUE) {
			$email = $this->input->post('email');
			$password = $this->input->post('password');

			$user_model = ModelFactory::make('user_model');
			$auth_use_case = new AuthenticateUserUseCase($user_model);
			$user = $auth_use_case->execute($email, $password);

			if ($user->has_multiple_roles()) {
				$this->session->set_userdata([
					'pending_role_selection' => TRUE,
					'pending_user_id' => $user->get_id(),
				]);
				redirect('entrar/selecionar-perfil');
			}

			$list_roles_use_case = new ListUserRolesUseCase(
				$user_model,
				ModelFactory::make('role_model')
			);
			$roles = $list_roles_use_case->execute((int) $user->get_id());

			$this->_establish_session($user, (string) $user->get_role(), $roles);
			$this->_redirect_by_role();
		}

		$data = [
			'page_name' => 'auth/login_form',
			'title' => 'Entrar — ' . get_institution_name(),
		];

		$this->load->view('layout/auth', $data);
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
	 * Redirect user to their active role panel.
	 *
	 * @return void
	 */
	private function _redirect_by_role(): void
	{
		$role = $this->session->userdata('user_role');
		if ($role === RoleSlug::STUDENT) {
			redirect('aluno/painel');
		}

		redirect('admin/painel');
	}
}
