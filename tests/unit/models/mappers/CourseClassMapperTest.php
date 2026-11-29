<?php

namespace tests\unit\models\mappers;

use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\models\dtos\CourseClassDatabase;
use app\models\mappers\CourseClassMapper;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Test suite for CourseClassMapper and CourseClassDatabase DTO.
 */
class CourseClassMapperTest extends TestCase
{
	/**
	 * Test mapping raw database DTO to CourseClass entity.
	 *
	 * @return void
	 */
	public function test_to_entity(): void
	{
		$dto = new CourseClassDatabase([
			'id' => 10,
			'course_id' => 3,
			'course_title' => 'PHP Moderno',
			'name' => 'Turma 2026.1',
			'description' => 'Descrição da turma',
			'status' => 'open_enrollment',
			'enrollment_limit_type' => 'limited',
			'max_students' => 45,
			'enrollment_starts_at' => '2026-01-01 08:00:00',
			'enrollment_ends_at' => '2026-01-20 23:59:59',
			'starts_at' => '2026-02-01 19:00:00',
			'ends_at' => '2026-05-30 22:00:00',
			'created_at' => '2026-01-01 00:00:00',
		]);

		$entity = CourseClassMapper::to_entity($dto);

		$this->assertInstanceOf(CourseClass::class, $entity);
		$this->assertEquals(10, $entity->get_id());
		$this->assertEquals(3, $entity->get_course_id());
		$this->assertEquals('PHP Moderno', $entity->get_course_title());
		$this->assertEquals('open_enrollment', (string) $entity->get_status());
		$this->assertEquals(45, $entity->get_enrollment_limit()->get_max_students());
	}

	/**
	 * Test mapping CourseClass entity to database arrays.
	 *
	 * @return void
	 */
	public function test_to_database_create_and_update(): void
	{
		$course_class = CourseClass::create(
			2,
			'Turma VIP',
			null,
			ClassStatus::in_progress(),
			EnrollmentLimit::unlimited(),
			null,
			null,
			new DateTime('2026-03-01 10:00:00'),
			new DateTime('2026-04-01 10:00:00'),
			7
		);

		$create_data = CourseClassMapper::to_database_create($course_class);
		$this->assertEquals(2, $create_data['course_id']);
		$this->assertEquals('Turma VIP', $create_data['name']);
		$this->assertEquals('unlimited', $create_data['enrollment_limit_type']);
		$this->assertNull($create_data['max_students']);

		$update_data = CourseClassMapper::to_database_update($course_class);
		$this->assertArrayHasKey('deleted_at', $update_data);
		$this->assertNull($update_data['deleted_at']);
	}
}
