<?php

namespace tests\feature\certificates;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for public certificate authenticity validation routes.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class VerifyFeatureTest extends FeatureTestCase
{
	/**
	 * Test public validation page loads without authentication.
	 *
	 * @return void
	 */
	public function test_public_validation_page_loads_without_login(): void
	{
		$response = $this->get('certificados/validar');

		$response->assertOk();
		$response->assertSee('Validação de Certificado');
	}

	/**
	 * Test validating an issued certificate via query string without login.
	 *
	 * @return void
	 */
	public function test_validates_certificate_via_query_parameter(): void
	{
		$fixture = $this->create_certificate_fixture();

		$response = $this->get('certificados/validar?codigo=' . urlencode(strtolower($fixture['validation_code'])));

		$response->assertOk();
		$response->assertSee('Certificado Autêntico e Válido');
		$response->assertSee('Rafael Nogueira');
		$response->assertSee('Engenharia de Software Moderna');
		$response->assertSee('60 horas');
		$response->assertSee($fixture['validation_code']);
		$response->assertDontSee($fixture['student_email']);
	}

	/**
	 * Test validating an issued certificate directly via URI segment without login.
	 *
	 * @return void
	 */
	public function test_validates_certificate_via_uri_segment(): void
	{
		$fixture = $this->create_certificate_fixture();

		$response = $this->get('certificados/validar/' . $fixture['validation_code']);

		$response->assertOk();
		$response->assertSee('Certificado Autêntico e Válido');
		$response->assertSee('Rafael Nogueira');
		$response->assertSee($fixture['validation_code']);
	}

	/**
	 * Test valid format code that does not exist renders clean not-found message.
	 *
	 * @return void
	 */
	public function test_non_existent_code_renders_not_found_message(): void
	{
		$response = $this->get('certificados/validar/CERT-0000-0000-0000');

		$response->assertOk();
		$response->assertSee('Certificado não encontrado');
		$response->assertSee('CERT-0000-0000-0000');
	}

	/**
	 * Test invalid validation code format returns 422 JSON or redirects cleanly on HTML.
	 *
	 * @return void
	 */
	public function test_invalid_code_format_handles_json_and_html(): void
	{
		$json_response = $this->withHeader('X-App-Json', 'application/json')
			->get('certificados/validar/CODIGO-INVALIDO');

		$json_response->assertStatus(422);

		$html_response = $this->get('certificados/validar/CODIGO-INVALIDO');

		$html_response->assertRedirect('certificados/validar');
		$html_response->assertSessionHas('error');
	}

	/**
	 * Create a certificate fixture in the database.
	 *
	 * @return array{validation_code: string, student_email: string}
	 */
	private function create_certificate_fixture(): array
	{
		$student_email = 'rafael.privado.' . uniqid() . '@ioedu.com.br';
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Rafael Nogueira',
			'email' => $student_email,
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Public Cert ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Engenharia de Software Moderna',
			'status' => 'active',
			'workload_in_hours' => 60,
			'certificate_enabled' => 1,
			'access_period_type' => 'lifetime',
		]);
		$enrollment_id = $this->haveInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $course_id,
			'origin' => 'free',
			'status' => 'active',
		]);

		$validation_code = 'CERT-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)) . '-CC33-DD44';
		$this->haveInDatabase('certificates', [
			'user_id' => $student_id,
			'course_id' => $course_id,
			'enrollment_id' => $enrollment_id,
			'validation_code' => $validation_code,
			'student_name_snapshot' => 'Rafael Nogueira',
			'course_title_snapshot' => 'Engenharia de Software Moderna',
			'workload_hours_snapshot' => 60,
			'institution_name_snapshot' => 'io.edu',
			'completed_at' => '2026-11-28 16:00:00',
			'issued_at' => '2026-11-28 16:05:00',
		]);

		return [
			'validation_code' => $validation_code,
			'student_email' => $student_email,
		];
	}
}
