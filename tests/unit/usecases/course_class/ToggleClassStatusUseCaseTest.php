<?php

namespace tests\unit\usecases\course_class;

use app\domain\course_class\CourseClass;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\usecases\course_class\ToggleClassStatusUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockClassRepository;

/**
 * Test suite for ToggleClassStatusUseCase.
 */
class ToggleClassStatusUseCaseTest extends TestCase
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
	 * Test changing status of an existing class.
	 *
	 * @return void
	 */
	public function test_toggle_class_status_success(): void
	{
		$saved = $this->class_repository->save(CourseClass::create(1, 'Turma Status'));

		$use_case = new ToggleClassStatusUseCase($this->class_repository);
		$updated = $use_case->execute((int) $saved->get_id(), 'in_progress');

		$this->assertEquals('in_progress', (string) $updated->get_status());
	}

	/**
	 * Test changing status to an invalid value throws ValidationException.
	 *
	 * @return void
	 */
	public function test_toggle_to_invalid_status_throws_validation(): void
	{
		$saved = $this->class_repository->save(CourseClass::create(1, 'Turma Status'));

		$use_case = new ToggleClassStatusUseCase($this->class_repository);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid class status');

		$use_case->execute((int) $saved->get_id(), 'invalid');
	}

	/**
	 * Test changing status of missing class throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_toggle_missing_class_throws_not_found(): void
	{
		$use_case = new ToggleClassStatusUseCase($this->class_repository);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Course class not found');

		$use_case->execute(999, 'completed');
	}
}
