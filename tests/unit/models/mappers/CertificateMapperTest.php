<?php

namespace tests\unit\models\mappers;

use app\domain\certificate\Certificate;
use app\models\dtos\CertificateDatabase;
use app\models\mappers\CertificateMapper;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for CertificateMapper and CertificateDatabase DTO.
 */
class CertificateMapperTest extends TestCase
{
	/**
	 * Test translating CertificateDatabase DTO to Certificate entity and back to insert payload.
	 *
	 * @return void
	 */
	public function test_maps_database_dto_to_entity_and_database_create(): void
	{
		$dto = new CertificateDatabase([
			'id' => 15,
			'user_id' => 7,
			'course_id' => 11,
			'enrollment_id' => 25,
			'validation_code' => 'CERT-AA11-BB22-CC33',
			'student_name_snapshot' => 'João Pedro',
			'course_title_snapshot' => 'Dominando CodeIgniter 3',
			'workload_hours_snapshot' => 60,
			'institution_name_snapshot' => 'io.edu',
			'completed_at' => '2026-11-29 10:00:00',
			'issued_at' => '2026-11-30 12:30:00',
			'created_at' => '2026-11-30 12:30:00',
			'updated_at' => null,
			'deleted_at' => null,
		]);

		$entity = CertificateMapper::to_entity($dto);

		$this->assertInstanceOf(Certificate::class, $entity);
		$this->assertSame(15, $entity->get_id());
		$this->assertSame('CERT-AA11-BB22-CC33', (string) $entity->get_validation_code());
		$this->assertSame('João Pedro', $entity->get_student_name_snapshot());
		$this->assertSame(60, $entity->get_workload_hours_snapshot());

		$payload = CertificateMapper::to_database_create($entity);
		$this->assertArrayNotHasKey('created_at', $payload);
		$this->assertArrayNotHasKey('updated_at', $payload);
		$this->assertSame(7, $payload['user_id']);
		$this->assertSame('CERT-AA11-BB22-CC33', $payload['validation_code']);
		$this->assertSame('2026-11-29 10:00:00', $payload['completed_at']);
		$this->assertSame('2026-11-30 12:30:00', $payload['issued_at']);
	}
}
