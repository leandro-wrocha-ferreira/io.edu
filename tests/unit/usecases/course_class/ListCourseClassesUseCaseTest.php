<?php

namespace tests\unit\usecases\course_class;

use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\usecases\course_class\ListCourseClassesUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockClassRepository;

/**
 * Test suite for ListCourseClassesUseCase.
 */
class ListCourseClassesUseCaseTest extends TestCase
{
	/** @var MockClassRepository */
	private MockClassRepository $class_repository;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		$this->class_repository = new MockClassRepository();
	}

	/**
	 * Test listing and filtering classes by course and status.
	 *
	 * @return void
	 */
	public function test_list_and_filter_classes(): void
	{
		$this->class_repository->save(CourseClass::create(1, 'Turma A', null, ClassStatus::open_enrollment()));
		$this->class_repository->save(CourseClass::create(2, 'Turma B', null, ClassStatus::draft()));

		$use_case = new ListCourseClassesUseCase($this->class_repository);
		$all = $use_case->execute();
		$this->assertCount(2, $all['data']);

		$filtered = $use_case->execute(0, 25, '', 'id', 'DESC', 1, 'open_enrollment');
		$this->assertCount(1, $filtered['data']);
		$this->assertEquals('Turma A', $filtered['data'][0]->get_name());
	}
}
