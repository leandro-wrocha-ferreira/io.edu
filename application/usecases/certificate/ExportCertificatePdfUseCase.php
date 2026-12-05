<?php

namespace app\usecases\certificate;

use app\domain\certificate\Certificate;
use app\domain\certificate\ports\PdfGeneratorInterface;
use app\domain\certificate\repositories\CertificateRepositoryInterface;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;

/**
 * Use case for exporting an immutable issued Certificate as a landscape A4 PDF binary.
 */
class ExportCertificatePdfUseCase
{
	private CertificateRepositoryInterface $certificate_repository;
	private PdfGeneratorInterface $pdf_generator;

	/**
	 * Constructor.
	 *
	 * @param CertificateRepositoryInterface $certificate_repository Certificate repository
	 * @param PdfGeneratorInterface $pdf_generator PDF generator adapter
	 */
	public function __construct(
		CertificateRepositoryInterface $certificate_repository,
		PdfGeneratorInterface $pdf_generator
	)
	{
		$this->certificate_repository = $certificate_repository;
		$this->pdf_generator = $pdf_generator;
	}

	/**
	 * Verify ownership and export the certificate PDF without rechecking enrollment or payment status.
	 *
	 * @param int $certificate_id Certificate ID
	 * @param int $user_id Authenticated user ID
	 * @param bool $is_admin Whether user has admin privileges
	 * @param callable|null $html_renderer Optional view renderer receiving template data array
	 * @param string $verification_base_url Base URL for public certificate validation
	 * @return array{
	 *     certificate: Certificate,
	 *     pdf_binary: string,
	 *     filename: string,
	 *     template_data: array<string, mixed>
	 * }
	 * @throws NotFoundException When certificate does not exist
	 * @throws ForbiddenException When user does not own the certificate and is not admin
	 */
	public function execute(
		int $certificate_id,
		int $user_id,
		bool $is_admin = false,
		?callable $html_renderer = null,
		string $verification_base_url = ''
	): array
	{
		$certificate = $this->certificate_repository->find_by_id($certificate_id);
		if ($certificate === null) {
			throw new NotFoundException("Certificate not found");
		}

		if (!$certificate->is_accessible_by($user_id, $is_admin)) {
			throw new ForbiddenException("You do not have permission to access this certificate");
		}

		$code = (string) $certificate->get_validation_code();
		$verification_url = $verification_base_url !== ''
			? rtrim($verification_base_url, '/') . '/' . $code
			: '/certificados/validar/' . $code;

		$template_data = [
			'certificate' => $certificate,
			'student_name' => $certificate->get_student_name_snapshot(),
			'course_title' => $certificate->get_course_title_snapshot(),
			'workload_hours' => $certificate->get_workload_hours_snapshot(),
			'institution_name' => $certificate->get_institution_name_snapshot(),
			'completed_at' => $certificate->get_completed_at(),
			'issued_at' => $certificate->get_issued_at(),
			'validation_code' => $code,
			'verification_url' => $verification_url,
		];

		$html = $html_renderer !== null
			? (string) $html_renderer($template_data)
			: $this->render_default_html($template_data);

		$pdf_binary = $this->pdf_generator->generate_landscape_a4($html);

		return [
			'certificate' => $certificate,
			'pdf_binary' => $pdf_binary,
			'filename' => 'certificado-' . $code . '.pdf',
			'template_data' => $template_data,
		];
	}

	/**
	 * Build standalone fallback HTML when no external template renderer callback is provided.
	 *
	 * @param array<string, mixed> $template_data Template context data
	 * @return string
	 */
	private function render_default_html(array $template_data): string
	{
		$student_name = htmlspecialchars((string) $template_data['student_name'], ENT_QUOTES, 'UTF-8');
		$course_title = htmlspecialchars((string) $template_data['course_title'], ENT_QUOTES, 'UTF-8');
		$institution_name = htmlspecialchars((string) $template_data['institution_name'], ENT_QUOTES, 'UTF-8');
		$validation_code = htmlspecialchars((string) $template_data['validation_code'], ENT_QUOTES, 'UTF-8');
		$verification_url = htmlspecialchars((string) $template_data['verification_url'], ENT_QUOTES, 'UTF-8');
		$completed_date = $template_data['completed_at']->format('d/m/Y');
		$workload_hours = $template_data['workload_hours'];
		$workload_text = ($workload_hours !== null && (int) $workload_hours > 0)
			? '<p>Carga horária: ' . (int) $workload_hours . ' horas</p>'
			: '';

		return "<!DOCTYPE html><html lang=\"pt-br\"><head><meta charset=\"UTF-8\">"
			. "<style>@page{size:A4 landscape;margin:0;}</style></head><body>"
			. "<h1>Certificado de Conclusão</h1>"
			. "<p>{$institution_name}</p>"
			. "<p>{$student_name}</p>"
			. "<p>{$course_title}</p>"
			. $workload_text
			. "<p>Concluído em {$completed_date}</p>"
			. "<p>Código: {$validation_code} ({$verification_url})</p>"
			. "</body></html>";
	}
}
