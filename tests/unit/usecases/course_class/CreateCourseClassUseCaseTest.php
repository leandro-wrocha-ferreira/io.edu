<?php

namespace tests\unit\usecases\course_class;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\usecases\course_class\CreateCourseClassUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseRepository;

/**
 * Test suite for CreateCourseClassUseCase.
 */
class CreateCourseClassUseCaseTest extends TestCase
{
	/** @var MockClassRepository */
	private MockClassRepository $class_repository;

	/** @var MockCourseRepository */
	private MockCourseRepository $course_repository;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		$this->class_repository = new MockClassRepository();
		$this->course_repository = new MockCourseRepository();
	}

	/**
	 * Test creating a course class successfully.
	 *
	 * @return void
	 */
	public function test_create_course_class_success(): void
	{
		$course = $this->course_repository->save(
			Course::create(1, 'Arquitetura PHP', CourseStatus::active(), CourseAccessPeriod::lifetime())
		);

		$use_case = new CreateCourseClassUseCase($this->class_repository, $this->course_repository);
		$created = $use_case->execute(
			(int) $course->get_id(),
			'Turma 2026.1',
			'Turma inaugural',
			'open_enrollment',
			'limited',
			40,
			new DateTime('2026-01-01 00:00:00'),
			new DateTime('2026-01-15 23:59:59'),
			new DateTime('2026-02-01 19:00:00'),
			new DateTime('2026-05-01 22:00:00')
		);

		$this->assertNotNull($created->get_id());
		$this->assertEquals('Turma 2026.1', $created->get_name());
		$this->assertEquals(40, $created->get_enrollment_limit()->get_max_students());
	}

	/**
	 * Test creating a class for non-existent course throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_create_class_for_missing_course_throws_not_found(): void
	{
		$use_case = new CreateCourseClassUseCase($this->class_repository, $this->course_repository);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Course not found');

		$use_case->execute(999, 'Turma Órfã');
	}

	/**
	 * Test creating a limited class with zero max_students throws ValidationException.
	 *
	 * @return void
	 */
	public function test_create_limited_class_with_invalid_capacity_throws_validation(): void
	{
		$course = $this->course_repository->save(
			Course::create(1, 'Arquitetura PHP', CourseStatus::active(), CourseAccessPeriod::lifetime())
		);

		$use_case = new CreateCourseClassUseCase($this->class_repository, $this->course_repository);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Max students must be greater than zero for limited classes');

		$use_case->execute((int) $course->get_id(), 'Turma Inválida', null, 'draft', 'limited', 0);
	}
}
