<?php

defined('BASEPATH') OR exit('No direct script access allowed');

use app\factories\LibraryFactory;
use app\factories\ModelFactory;
use app\usecases\identity\ListAuthProviderSettingsUseCase;
use app\usecases\identity\UpdateAuthProviderSettingUseCase;

/**
 * Auth Settings Controller (Admin)
 *
 * Manages platform authentication providers (password, magic link, Google, Microsoft).
 */
class Auth_settings extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Display authentication provider settings management screen.
	 *
	 * @return void
	 */
	public function index()
	{
		$use_case = new ListAuthProviderSettingsUseCase(
			ModelFactory::make('auth_provider_setting_model')
		);

		$data = [
			'page_name' => 'admin/auth_settings/index',
			'title' => 'Configurações de Autenticação',
			'providers' => $use_case->execute(),
			'redirect_uris' => [
				'google' => base_url('entrar/oauth/callback/google'),
				'microsoft' => base_url('entrar/oauth/callback/microsoft'),
			],
			'page_js' => ['admin/auth_settings/index.js'],
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Update configuration for a single authentication provider.
	 *
	 * @return void
	 */
	public function update()
	{
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('provider', 'Provedor', 'required|trim');
			$this->form_validation->set_rules('client_id', 'Client ID', 'trim|max_length[255]');
			$this->form_validation->set_rules('client_secret', 'Client Secret', 'trim|max_length[500]');
			$this->form_validation->set_rules('tenant_id', 'Tenant ID', 'trim|max_length[100]');
			$this->form_validation->set_rules('ttl_minutes', 'Validade do Link Mágico', 'trim|integer');

			if ($this->form_validation->run() === TRUE) {
				$raw_ttl = $this->input->post('ttl_minutes');
				$ttl_minutes = ($raw_ttl !== null && trim((string) $raw_ttl) !== '') ? (int) $raw_ttl : 15;

				$use_case = new UpdateAuthProviderSettingUseCase(
					ModelFactory::make('auth_provider_setting_model'),
					LibraryFactory::make('credential_encryption_library')
				);

				$use_case->execute(
					(string) $this->input->post('provider'),
					$this->input->post('is_enabled') === '1',
					$this->input->post('client_id') !== null ? (string) $this->input->post('client_id') : null,
					$this->input->post('client_secret') !== null ? (string) $this->input->post('client_secret') : null,
					$this->input->post('tenant_id') !== null ? (string) $this->input->post('tenant_id') : null,
					$this->input->post('allow_auto_register') === '1',
					$ttl_minutes,
					$this->session->userdata('user_id') ? (int) $this->session->userdata('user_id') : null
				);

				$this->session->set_flashdata('success', 'Configurações de autenticação atualizadas com sucesso!');
				redirect('admin/configuracoes-autenticacao');
			}
		} else {
			redirect('admin/configuracoes-autenticacao');
		}

		$list_use_case = new ListAuthProviderSettingsUseCase(
			ModelFactory::make('auth_provider_setting_model')
		);

		$data = [
			'page_name' => 'admin/auth_settings/index',
			'title' => 'Configurações de Autenticação',
			'providers' => $list_use_case->execute(),
			'redirect_uris' => [
				'google' => base_url('entrar/oauth/callback/google'),
				'microsoft' => base_url('entrar/oauth/callback/microsoft'),
			],
			'page_js' => ['admin/auth_settings/index.js'],
		];

		$this->load->view('layout/admin', $data);
	}
}
