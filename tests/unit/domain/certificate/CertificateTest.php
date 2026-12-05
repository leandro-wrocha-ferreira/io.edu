<?php

namespace tests\unit\domain\certificate;

use app\domain\certificate\Certificate;
use app\domain\certificate\value_objects\ValidationCode;
use app\domain\exceptions\ValidationException;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Certificate domain entity.
 */
class CertificateTest extends TestCase
{
	/**
	 * Test creating a Certificate freezes snapshots and checks ownership.
	 *
	 * @return void
	 */
	public function test_create_certificate_with_valid_snapshots(): void
	{
		$completed_at = new DateTime('2026-11-30 14:00:00');
		$issued_at = new DateTime('2026-11-30 15:00:00');
		$code = new ValidationCode('CERT-1234-ABCD-5678');

		$certificate = Certificate::create(
			10,
			20,
			30,
			$code,
			'Maria Silva',
			'Arquitetura PHP Moderna',
			40,
			'io.edu',
			$completed_at,
			$issued_at,
			5
		);

		$this->assertSame(5, $certificate->get_id());
		$this->assertSame(10, $certificate->get_user_id());
		$this->assertSame(20, $certificate->get_course_id());
		$this->assertSame(30, $certificate->get_enrollment_id());
		$this->assertSame('CERT-1234-ABCD-5678', (string) $certificate->get_validation_code());
		$this->assertSame('Maria Silva', $certificate->get_student_name_snapshot());
		$this->assertSame('Arquitetura PHP Moderna', $certificate->get_course_title_snapshot());
		$this->assertSame(40, $certificate->get_workload_hours_snapshot());
		$this->assertSame('io.edu', $certificate->get_institution_name_snapshot());
		$this->assertTrue($certificate->belongs_to(10));
		$this->assertFalse($certificate->belongs_to(99));
		$this->assertTrue($certificate->is_accessible_by(99, true));
		$this->assertFalse($certificate->is_accessible_by(99, false));
	}

	/**
	 * Test invalid IDs throw ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_ids_throw_validation_exception(): void
	{
		$this->expectException(ValidationException::class);

		Certificate::create(
			0,
			20,
			30,
			'CERT-1234-ABCD-5678',
			'Maria Silva',
			'Curso Teste',
			40,
			'io.edu',
			new DateTime()
		);
	}

	/**
	 * Test empty student snapshot throws ValidationException.
	 *
	 * @return void
	 */
	public function test_empty_student_name_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);

		Certificate::create(
			10,
			20,
			30,
			'CERT-1234-ABCD-5678',
			'   ',
			'Curso Teste',
			40,
			'io.edu',
			new DateTime()
		);
	}

	/**
	 * Test negative workload hours throw ValidationException.
	 *
	 * @return void
	 */
	public function test_negative_workload_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);

		Certificate::create(
			10,
			20,
			30,
			'CERT-1234-ABCD-5678',
			'Maria Silva',
			'Curso Teste',
			-5,
			'io.edu',
			new DateTime()
		);
	}
}
