<?php

namespace tests\unit\domain\course_class;

use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\domain\exceptions\ValidationException;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Test suite for CourseClass entity and its Value Objects.
 */
class CourseClassTest extends TestCase
{
	/**
	 * Test creating a valid CourseClass with limited seats and valid windows.
	 *
	 * @return void
	 */
	public function test_create_valid_course_class(): void
	{
		$course_class = CourseClass::create(
			1,
			'Turma 2026.1',
			'Turma noturna',
			ClassStatus::open_enrollment(),
			EnrollmentLimit::limited(30),
			new DateTime('2026-01-01 00:00:00'),
			new DateTime('2026-01-31 23:59:59'),
			new DateTime('2026-02-01 19:00:00'),
			new DateTime('2026-06-30 22:00:00')
		);

		$this->assertEquals(1, $course_class->get_course_id());
		$this->assertEquals('Turma 2026.1', $course_class->get_name());
		$this->assertEquals('open_enrollment', (string) $course_class->get_status());
		$this->assertTrue($course_class->get_enrollment_limit()->is_limited());
		$this->assertEquals(30, $course_class->get_enrollment_limit()->get_max_students());
		$this->assertFalse($course_class->is_deleted());
	}

	/**
	 * Test that empty class name throws ValidationException.
	 *
	 * @return void
	 */
	public function test_empty_name_throws_validation_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Class name cannot be empty');

		CourseClass::create(1, '   ');
	}

	/**
	 * Test that limited enrollment without positive max_students throws ValidationException.
	 *
	 * @return void
	 */
	public function test_limited_capacity_without_positive_max_students_throws_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Max students must be greater than zero for limited classes');

		new EnrollmentLimit(EnrollmentLimit::TYPE_LIMITED, 0);
	}

	/**
	 * Test that invalid enrollment window throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_enrollment_window_throws_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Enrollment end date must be after enrollment start date');

		CourseClass::create(
			1,
			'Turma Teste',
			null,
			ClassStatus::draft(),
			EnrollmentLimit::unlimited(),
			new DateTime('2026-02-10 00:00:00'),
			new DateTime('2026-02-01 00:00:00')
		);
	}

	/**
	 * Test that invalid class period window throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_class_period_window_throws_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Class end date must be after class start date');

		CourseClass::create(
			1,
			'Turma Teste',
			null,
			ClassStatus::draft(),
			EnrollmentLimit::unlimited(),
			null,
			null,
			new DateTime('2026-06-10 00:00:00'),
			new DateTime('2026-06-01 00:00:00')
		);
	}

	/**
	 * Test invalid status throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_status_throws_exception(): void
	{
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid class status');

		new ClassStatus('unknown_status');
	}
}
