<?php

defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\authorization\constants\PermissionSlug;
use app\domain\identity\constants\RoleSlug;
use app\factories\ModelFactory;

/**
 * Authentication and RBAC Middleware
 *
 * Checks if the user is authenticated, grants total bypass to admin,
 * and verifies granular permissions directly from the database for non-admin users.
 *
 * Hook registered in post_controller_constructor.
 */
class Middleware
{
	/**
	 * Map URI segments to permission slugs.
	 *
	 * @var array<string, string>
	 */
	private array $route_permission_map = [
		'admin/painel' => PermissionSlug::DASHBOARD_VIEW,

		// Usuários
		'admin/usuarios' => PermissionSlug::USERS_VIEW,
		'admin/usuarios/dados' => PermissionSlug::USERS_VIEW,
		'admin/usuarios/novo' => PermissionSlug::USERS_CREATE,
		'admin/usuarios/editar' => PermissionSlug::USERS_EDIT,
		'admin/usuarios/ativar' => PermissionSlug::USERS_TOGGLE_STATUS,
		'admin/usuarios/desativar' => PermissionSlug::USERS_TOGGLE_STATUS,
		'admin/usuarios/excluir' => PermissionSlug::USERS_DELETE,

		// Perfis
		'admin/perfis' => PermissionSlug::ROLES_VIEW,
		'admin/perfis/dados' => PermissionSlug::ROLES_VIEW,
		'admin/perfis/novo' => PermissionSlug::ROLES_CREATE,
		'admin/perfis/editar' => PermissionSlug::ROLES_EDIT,
		'admin/perfis/excluir' => PermissionSlug::ROLES_DELETE,

		// Cursos 
		'admin/cursos' => PermissionSlug::COURSES_VIEW,
		'admin/cursos/dados' => PermissionSlug::COURSES_VIEW,
		'admin/cursos/novo' => PermissionSlug::COURSES_CREATE,
		'admin/cursos/editar' => PermissionSlug::COURSES_EDIT,
		'admin/cursos/arquivar' => PermissionSlug::COURSES_EDIT,
		'admin/cursos/excluir' => PermissionSlug::COURSES_DELETE,
		'admin/cursos/modulos' => PermissionSlug::COURSES_EDIT,
		'admin/cursos/aulas' => PermissionSlug::COURSES_EDIT,
		'admin/cursos/blocos' => PermissionSlug::COURSES_EDIT,
		'admin/storage' => PermissionSlug::COURSES_EDIT,

		// Categorias
		'admin/categorias' => PermissionSlug::CATEGORIES_VIEW,
		'admin/categorias/dados' => PermissionSlug::CATEGORIES_VIEW,
		'admin/categorias/nova' => PermissionSlug::CATEGORIES_CREATE,
		'admin/categorias/editar' => PermissionSlug::CATEGORIES_EDIT,
		'admin/categorias/excluir' => PermissionSlug::CATEGORIES_DELETE,

		// Centros de Custo
		'admin/centros-de-custo' => PermissionSlug::COURSES_VIEW,
		'admin/centros-de-custo/dados' => PermissionSlug::COURSES_VIEW,
		'admin/centros-de-custo/novo' => PermissionSlug::COURSES_CREATE,
		'admin/centros-de-custo/editar' => PermissionSlug::COURSES_EDIT,
		'admin/centros-de-custo/excluir' => PermissionSlug::COURSES_DELETE,

		// Configurações de Pagamento
		'admin/configuracoes-pagamento' => PermissionSlug::COURSES_VIEW,
		'admin/configuracoes-pagamento/dados' => PermissionSlug::COURSES_VIEW,
		'admin/configuracoes-pagamento/novo' => PermissionSlug::COURSES_CREATE,
		'admin/configuracoes-pagamento/editar' => PermissionSlug::COURSES_EDIT,
		'admin/configuracoes-pagamento/excluir' => PermissionSlug::COURSES_DELETE,

		// Configurações de Autenticação
		'admin/configuracoes-autenticacao' => PermissionSlug::AUTH_SETTINGS_VIEW,
		'admin/configuracoes-autenticacao/salvar' => PermissionSlug::AUTH_SETTINGS_EDIT,
		'admin/auth_settings' => PermissionSlug::AUTH_SETTINGS_VIEW,
		'admin/auth_settings/update' => PermissionSlug::AUTH_SETTINGS_EDIT,

		// Controller Path Aliases & Future Modules
		'admin/users' => PermissionSlug::USERS_VIEW,
		'admin/roles' => PermissionSlug::ROLES_VIEW,
		'admin/courses' => PermissionSlug::COURSES_VIEW,
		'admin/categories' => PermissionSlug::CATEGORIES_VIEW,
		'admin/cost_centers' => PermissionSlug::COURSES_VIEW,
		'admin/payment_configurations' => PermissionSlug::COURSES_VIEW,
		'admin/modules' => PermissionSlug::COURSES_EDIT,
		'admin/lessons' => PermissionSlug::COURSES_EDIT,
		'admin/blocks' => PermissionSlug::COURSES_EDIT,
		// Turmas
		'admin/classes' => PermissionSlug::COURSES_VIEW,
		'admin/evaluations' => PermissionSlug::COURSES_VIEW,
		'admin/reports' => PermissionSlug::DASHBOARD_VIEW,
		'admin/turmas' => PermissionSlug::COURSES_VIEW,
		'admin/turmas/dados' => PermissionSlug::COURSES_VIEW,
		'admin/turmas/novo' => PermissionSlug::COURSES_CREATE,
		'admin/turmas/editar' => PermissionSlug::COURSES_EDIT,
		'admin/turmas/status' => PermissionSlug::COURSES_EDIT,
		'admin/avaliacoes' => PermissionSlug::COURSES_VIEW,
		'admin/relatorios' => PermissionSlug::DASHBOARD_VIEW,

		// Mural de Avisos e Notificações
		'admin/announcements' => PermissionSlug::NOTIFICATIONS_VIEW,
		'admin/avisos' => PermissionSlug::NOTIFICATIONS_VIEW,
		'admin/avisos/dados' => PermissionSlug::NOTIFICATIONS_VIEW,
		'admin/avisos/novo' => PermissionSlug::NOTIFICATIONS_CREATE,
		'admin/avisos/alunos-opcoes' => PermissionSlug::NOTIFICATIONS_CREATE,
		'admin/avisos/excluir' => PermissionSlug::NOTIFICATIONS_DELETE,
		'admin/avisos/recebidos' => null,
	];

	/**
	 * Validate access to the current route.
	 *
	 * @return void
	 */
	public function validate()
	{
		if (is_cli()) {
			return;
		}

		$CI =& get_instance();
		$CI->load->library('session');

		$primary_segment = $CI->uri->segment(1) ?? '';
		$public_routes = ['', 'entrar', 'sair', 'cadastrar', 'confirmar-email', 'reenviar-confirmacao', 'esqueci-minha-senha', 'redefinir-senha', 'cursos', 'webhooks', 'certificados'];

		if (in_array((string) $primary_segment, $public_routes, true)) {
			return;
		}

		if (!$CI->session->userdata('logged_in')) {
			redirect(base_url('entrar'));
		}

		$user_role = $CI->session->userdata('user_role');
		$user_id = (int) $CI->session->userdata('user_id');

		// Admin has total unrestricted access to everything
		if ($user_role === RoleSlug::ADMIN) {
			return;
		}

		if ($primary_segment === 'admin') {
			if ($user_role === RoleSlug::STUDENT) {
				$this->_render_403();
			}

			$secondary_segment = $CI->uri->segment(2) ?? '';
			$tertiary_segment = $CI->uri->segment(3) ?? '';

			$full_path = trim("admin/{$secondary_segment}/{$tertiary_segment}", '/');
			$base_path = trim("admin/{$secondary_segment}", '/');

			$required_permission = array_key_exists($full_path, $this->route_permission_map)
				? $this->route_permission_map[$full_path]
				: ($this->route_permission_map[$base_path] ?? null);

			if ($required_permission !== null) {
				/** @var \User_model $user_model */
				$user_model = ModelFactory::make('user_model');
				if (!$user_model->has_permission($user_id, $required_permission)) {
					$this->_render_403();
				}
			}
		} elseif ($primary_segment === 'aluno') {
			if ($user_role !== RoleSlug::STUDENT && $user_role !== RoleSlug::ADMIN) {
				$this->_render_403();
			}
		}
	}

	/**
	 * Render 403 Forbidden error page.
	 *
	 * @return void
	 */
	private function _render_403()
	{
		set_status_header(403);
		include APPPATH . 'views/errors/html/error_403.php';
		exit;
	}
}
