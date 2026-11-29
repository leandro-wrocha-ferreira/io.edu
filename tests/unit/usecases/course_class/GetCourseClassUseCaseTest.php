<?php

namespace tests\unit\usecases\course_class;

use app\domain\course_class\CourseClass;
use app\domain\exceptions\NotFoundException;
use app\usecases\course_class\GetCourseClassUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockClassRepository;

/**
 * Test suite for GetCourseClassUseCase.
 */
class GetCourseClassUseCaseTest extends TestCase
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
	 * Test retrieving an existing class by ID.
	 *
	 * @return void
	 */
	public function test_get_existing_class(): void
	{
		$saved = $this->class_repository->save(CourseClass::create(1, 'Turma Única'));

		$use_case = new GetCourseClassUseCase($this->class_repository);
		$found = $use_case->execute((int) $saved->get_id());

		$this->assertEquals('Turma Única', $found->get_name());
	}

	/**
	 * Test retrieving a missing class throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_get_missing_class_throws_not_found(): void
	{
		$use_case = new GetCourseClassUseCase($this->class_repository);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Course class not found');

		$use_case->execute(999);
	}
}
