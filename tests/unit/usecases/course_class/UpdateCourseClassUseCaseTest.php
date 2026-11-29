<?php

namespace tests\unit\usecases\course_class;

use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course_class\CourseClass;
use app\domain\exceptions\NotFoundException;
use app\usecases\course_class\UpdateCourseClassUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseRepository;

/**
 * Test suite for UpdateCourseClassUseCase.
 */
class UpdateCourseClassUseCaseTest extends TestCase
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
	 * Test updating an existing class successfully.
	 *
	 * @return void
	 */
	public function test_update_course_class_success(): void
	{
		$course = $this->course_repository->save(
			Course::create(1, 'Curso Base', CourseStatus::active(), CourseAccessPeriod::lifetime())
		);
		$existing_class = $this->class_repository->save(
			CourseClass::create((int) $course->get_id(), 'Turma Antiga')
		);

		$use_case = new UpdateCourseClassUseCase($this->class_repository, $this->course_repository);
		$updated = $use_case->execute(
			(int) $existing_class->get_id(),
			(int) $course->get_id(),
			'Turma Atualizada',
			'Nova descrição',
			'open_enrollment',
			'limited',
			25
		);

		$this->assertEquals('Turma Atualizada', $updated->get_name());
		$this->assertEquals('open_enrollment', (string) $updated->get_status());
		$this->assertEquals(25, $updated->get_enrollment_limit()->get_max_students());
	}

	/**
	 * Test updating non-existent class throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_update_missing_class_throws_not_found(): void
	{
		$use_case = new UpdateCourseClassUseCase($this->class_repository, $this->course_repository);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Course class not found');

		$use_case->execute(999, 1, 'Turma X');
	}
}
