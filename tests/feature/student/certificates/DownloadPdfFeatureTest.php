<?php

namespace tests\feature\student\certificates;

use tests\feature\FeatureTestCase;
use tests\feature\support\CI3State;
use tests\unit\mocks\services\MockPdfGenerator;

/**
 * Feature tests for student certificate PDF download endpoint.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class DownloadPdfFeatureTest extends FeatureTestCase
{
	/**
	 * Reset mocked CI3 state after each test.
	 *
	 * @return void
	 */
	protected function tearDown(): void
	{
		CI3State::$mocks = [];
		parent::tearDown();
	}

	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->get('aluno/certificados/1/pdf');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test owner downloads rendered PDF binary with application/pdf Content-Type header using mock PDF adapter.
	 *
	 * @return void
	 */
	public function test_owner_downloads_pdf_with_expected_headers_and_template_content(): void
	{
		$fixture = $this->create_issued_certificate_fixture('active', 'paid');

		$mock_pdf = new MockPdfGenerator();
		CI3State::$mocks['library']['pdf_library'] = $mock_pdf;

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->get('aluno/certificados/' . $fixture['certificate_id'] . '/pdf');

		$response->assertOk();
		$headers = $response->getHeaders();
		$this->assertArrayHasKey('Content-Type', $headers);
		$this->assertSame('application/pdf', $headers['Content-Type']);
		$this->assertArrayHasKey('Content-Disposition', $headers);
		$this->assertStringContainsString('certificado-' . $fixture['validation_code'] . '.pdf', $headers['Content-Disposition']);
		$this->assertSame($mock_pdf->fake_pdf_binary, $response->getContent());
		$this->assertSame(1, $mock_pdf->call_count);
		$this->assertStringContainsString('Fernanda Ribeiro', (string) $mock_pdf->last_html);
		$this->assertStringContainsString('Arquitetura DDD na Prática', (string) $mock_pdf->last_html);
		$this->assertStringContainsString('45 horas', (string) $mock_pdf->last_html);
		$this->assertStringContainsString($fixture['validation_code'], (string) $mock_pdf->last_html);
		$this->assertStringContainsString('@page', (string) $mock_pdf->last_html);
		$this->assertStringContainsString('A4 landscape', (string) $mock_pdf->last_html);
	}

	/**
	 * Test issued certificate remains downloadable even after enrollment is canceled and order refunded.
	 *
	 * @return void
	 */
	public function test_issued_certificate_remains_downloadable_after_enrollment_canceled_and_order_refunded(): void
	{
		$fixture = $this->create_issued_certificate_fixture('canceled', 'refunded');

		$mock_pdf = new MockPdfGenerator();
		CI3State::$mocks['library']['pdf_library'] = $mock_pdf;

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->get('aluno/certificados/' . $fixture['certificate_id'] . '/pdf');

		$response->assertOk();
		$headers = $response->getHeaders();
		$this->assertSame('application/pdf', $headers['Content-Type'] ?? null);
		$this->assertSame($mock_pdf->fake_pdf_binary, $response->getContent());
	}

	/**
	 * Test another student cannot download someone else's certificate.
	 *
	 * @return void
	 */
	public function test_other_student_receives_403(): void
	{
		$fixture = $this->create_issued_certificate_fixture('active', 'paid');
		CI3State::$mocks['library']['pdf_library'] = new MockPdfGenerator();

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id'] + 500])
			->withHeader('X-App-Json', 'application/json')
			->get('aluno/certificados/' . $fixture['certificate_id'] . '/pdf');

		$response->assertStatus(403);
	}

	/**
	 * Test admin can download any student's certificate PDF.
	 *
	 * @return void
	 */
	public function test_admin_can_download_student_certificate_pdf(): void
	{
		$fixture = $this->create_issued_certificate_fixture('active', 'paid');
		$mock_pdf = new MockPdfGenerator();
		CI3State::$mocks['library']['pdf_library'] = $mock_pdf;

		$response = $this->actingAsAdmin()
			->get('aluno/certificados/' . $fixture['certificate_id'] . '/pdf');

		$response->assertOk();
		$this->assertSame($mock_pdf->fake_pdf_binary, $response->getContent());
	}

	/**
	 * Test missing certificate returns 404 JSON.
	 *
	 * @return void
	 */
	public function test_missing_certificate_returns_404(): void
	{
		CI3State::$mocks['library']['pdf_library'] = new MockPdfGenerator();

		$response = $this->actingAsStudent()
			->withHeader('X-App-Json', 'application/json')
			->get('aluno/certificados/999999/pdf');

		$response->assertStatus(404);
	}

	/**
	 * Create an issued certificate fixture with specified post-issuance enrollment/order status.
	 *
	 * @param string $enrollment_status Enrollment status
	 * @param string $order_status Order status
	 * @return array{student_id: int, certificate_id: int, validation_code: string}
	 */
	private function create_issued_certificate_fixture(string $enrollment_status, string $order_status): array
	{
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Fernanda Ribeiro',
			'email' => 'fernanda.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat PDF ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Arquitetura DDD na Prática',
			'status' => 'inactive',
			'workload_in_hours' => 45,
			'certificate_enabled' => 1,
			'access_period_type' => 'lifetime',
		]);
		$product_id = $this->haveInDatabase('products', [
			'course_id' => $course_id,
			'is_free' => 0,
			'price_in_cents' => 25000,
			'currency' => 'BRL',
			'billing_model' => 'one_time',
			'max_installments' => 1,
			'payment_methods' => json_encode(['pix']),
		]);
		$order_id = $this->haveInDatabase('orders', [
			'reference_id' => 'ORD-PDF-' . uniqid(),
			'idempotency_key' => 'idem-pdf-' . uniqid(),
			'user_id' => $student_id,
			'course_id' => $course_id,
			'product_id' => $product_id,
			'billing_model' => 'one_time',
			'payment_method' => 'pix',
			'installments' => 1,
			'amount_in_cents' => 25000,
			'currency' => 'BRL',
			'status' => $order_status,
			'commercial_snapshot' => json_encode(['course_title' => 'Arquitetura DDD na Prática']),
		]);
		$enrollment_id = $this->haveInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $course_id,
			'order_id' => $order_id,
			'origin' => 'one_time',
			'status' => $enrollment_status,
		]);

		$validation_code = 'CERT-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)) . '-AA11-BB22';
		$certificate_id = $this->haveInDatabase('certificates', [
			'user_id' => $student_id,
			'course_id' => $course_id,
			'enrollment_id' => $enrollment_id,
			'validation_code' => $validation_code,
			'student_name_snapshot' => 'Fernanda Ribeiro',
			'course_title_snapshot' => 'Arquitetura DDD na Prática',
			'workload_hours_snapshot' => 45,
			'institution_name_snapshot' => 'io.edu',
			'completed_at' => '2026-11-25 14:00:00',
			'issued_at' => '2026-11-25 14:05:00',
		]);

		return [
			'student_id' => $student_id,
			'certificate_id' => $certificate_id,
			'validation_code' => $validation_code,
		];
	}
}
