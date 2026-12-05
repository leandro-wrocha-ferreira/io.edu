<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\factories\ModelFactory;
use app\usecases\certificate\VerifyCertificateAuthenticityUseCase;

/**
 * Public Certificates Controller
 *
 * Provides unauthenticated public authenticity verification by validation code.
 */
class Certificates extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Public certificate authenticity verification page.
	 *
	 * @param string|null $code Optional validation code in URI segment
	 * @return void
	 */
	public function verify(?string $code = null)
	{
		$query_code = $this->input->get('codigo');
		$has_submission = $code !== null || $query_code !== null;
		$raw_code = $code !== null ? urldecode($code) : (string) ($query_code ?? '');

		$searched = false;
		$found = false;
		$certificate = null;
		$normalized_code = '';

		if ($has_submission) {
			$use_case = new VerifyCertificateAuthenticityUseCase(ModelFactory::make('certificate_model'));
			$result = $use_case->execute($raw_code);
			$searched = true;
			$found = $result['found'];
			$certificate = $result['certificate'];
			$normalized_code = $result['code'];
		}

		$data = [
			'title' => 'Validar Certificado — ' . get_institution_name(),
			'page_name' => 'public/certificate_validation',
			'searched' => $searched,
			'found' => $found,
			'certificate' => $certificate,
			'normalized_code' => $normalized_code,
			'raw_code' => $raw_code,
		];

		$this->load->view('layout/public', $data);
	}

	/**
	 * Fallback redirect URL for public validation errors.
	 *
	 * @return string
	 */
	protected function get_redirect_back_url(): string
	{
		return site_url('certificados/validar');
	}
}
