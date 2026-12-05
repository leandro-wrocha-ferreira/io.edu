<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\factories\LibraryFactory;
use app\factories\ModelFactory;
use app\usecases\certificate\ExportCertificatePdfUseCase;
use app\usecases\certificate\IssueCourseCertificateUseCase;
use app\usecases\certificate\ListStudentCertificatesUseCase;

/**
 * Certificates Controller (Student Area)
 *
 * Manages student certificate listing, eligibility-checked issuance,
 * and unrestricted PDF export of already issued certificates.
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
	 * List issued certificates and active courses eligible for certificate issuance.
	 *
	 * @return void
	 */
	public function index()
	{
		$user_id = (int) $this->session->userdata('user_id');

		$use_case = new ListStudentCertificatesUseCase(
			ModelFactory::make('certificate_model'),
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('enrollment_lesson_progress_model')
		);
		$certificates_data = $use_case->execute($user_id);

		$data = [
			'title' => 'Meus Certificados — ' . get_institution_name(),
			'page_name' => 'student/certificates/index',
			'issued_certificates' => $certificates_data['issued_certificates'],
			'eligible_courses' => $certificates_data['eligible_courses'],
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Issue a course completion certificate via POST after full eligibility validation.
	 *
	 * @param int $course_id Course ID
	 * @return void
	 */
	public function issue(int $course_id)
	{
		if ($this->input->method() === 'post') {
			$user_id = (int) $this->session->userdata('user_id');

			$use_case = new IssueCourseCertificateUseCase(
				ModelFactory::make('certificate_model'),
				ModelFactory::make('enrollment_model'),
				ModelFactory::make('course_model'),
				ModelFactory::make('course_module_model'),
				ModelFactory::make('course_lesson_model'),
				ModelFactory::make('enrollment_lesson_progress_model'),
				ModelFactory::make('user_model'),
				ModelFactory::make('order_model'),
				ModelFactory::make('charge_model'),
				ModelFactory::make('subscription_model')
			);
			$certificate = $use_case->execute($user_id, (int) $course_id, get_institution_name());

			if ($this->wants_json()) {
				json_response([
					'success' => true,
					'message' => 'Certificado emitido com sucesso!',
					'data' => [
						'id' => $certificate->get_id(),
						'course_id' => $certificate->get_course_id(),
						'validation_code' => (string) $certificate->get_validation_code(),
					],
				]);
				return;
			}

			$this->session->set_flashdata('success', 'Certificado emitido com sucesso!');
			redirect('aluno/certificados');
		}

		if ($this->wants_json()) {
			json_response(['error' => true, 'message' => 'Método não permitido.'], 405);
			return;
		}

		redirect('aluno/certificados');
	}

	/**
	 * Render and stream an issued certificate PDF binary without enrollment or payment revalidation.
	 *
	 * @param int $certificate_id Certificate ID
	 * @return void
	 */
	public function download_pdf(int $certificate_id)
	{
		$user_id = (int) $this->session->userdata('user_id');
		$is_admin = (bool) $this->session->userdata('is_admin');

		$use_case = new ExportCertificatePdfUseCase(
			ModelFactory::make('certificate_model'),
			LibraryFactory::make('pdf_library')
		);

		$result = $use_case->execute(
			(int) $certificate_id,
			$user_id,
			$is_admin,
			function (array $template_data): string {
				return (string) $this->load->view('certificates/template_default', $template_data, true);
			},
			base_url('certificados/validar')
		);

		response_pdf($result['pdf_binary'], $result['filename']);
	}

	/**
	 * Fallback redirect URL when an application exception occurs in HTML requests.
	 *
	 * @return string
	 */
	protected function get_redirect_back_url(): string
	{
		$referer = $this->input->server('HTTP_REFERER');
		return $referer ?: site_url('aluno/certificados');
	}
}
