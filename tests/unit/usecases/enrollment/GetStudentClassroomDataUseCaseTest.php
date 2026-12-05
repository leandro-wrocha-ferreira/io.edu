<?php

namespace tests\unit\usecases\enrollment;

use app\domain\course\constants\BlockType;
use app\domain\course\constants\ContentStatus;
use app\domain\course\Course;
use app\domain\course\CourseLesson;
use app\domain\course\CourseModule;
use app\domain\course\LessonBlock;
use app\domain\course\value_objects\CourseStatus;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\EnrollmentLessonNote;
use app\domain\enrollment\EnrollmentLessonProgress;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\usecases\enrollment\GetStudentClassroomDataUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentLessonNoteRepository;
use tests\unit\mocks\repositories\MockEnrollmentLessonProgressRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockLessonBlockRepository;

/**
 * Unit tests for GetStudentClassroomDataUseCase.
 */
class GetStudentClassroomDataUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockCourseModuleRepository $module_repository;
	private MockCourseLessonRepository $lesson_repository;
	private MockLessonBlockRepository $block_repository;
	private MockEnrollmentLessonProgressRepository $progress_repository;
	private MockEnrollmentLessonNoteRepository $note_repository;
	private GetStudentClassroomDataUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->module_repository = new MockCourseModuleRepository();
		$this->lesson_repository = new MockCourseLessonRepository();
		$this->block_repository = new MockLessonBlockRepository();
		$this->progress_repository = new MockEnrollmentLessonProgressRepository();
		$this->note_repository = new MockEnrollmentLessonNoteRepository();

		$this->use_case = new GetStudentClassroomDataUseCase(
			$this->enrollment_repository,
			$this->course_repository,
			$this->module_repository,
			$this->lesson_repository,
			$this->block_repository,
			$this->progress_repository,
			$this->note_repository
		);
	}

	/**
	 * Test classroom data selects the first uncompleted published lesson and classifies blocks.
	 *
	 * @return void
	 */
	public function test_returns_classroom_data_with_first_uncompleted_lesson(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Arquitetura PHP', status: CourseStatus::ACTIVE));
		$enrollment = Enrollment::create(10, (int) $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate(new DateTime('+30 days'));
		$saved_enrollment = $this->enrollment_repository->save($enrollment);

		$module = $this->module_repository->save(CourseModule::create((int) $course->get_id(), 'Módulo 1', null, 1, ContentStatus::PUBLISHED));
		$lesson_one = $this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Aula 1', 'Intro', 1, ContentStatus::PUBLISHED));
		$lesson_two = $this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Aula 2', 'Prática', 2, ContentStatus::PUBLISHED));
		$this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Aula Rascunho', null, 3, ContentStatus::DRAFT));

		$this->block_repository->save(LessonBlock::create((int) $lesson_two->get_id(), BlockType::VIDEO, [
			'provider' => 'youtube',
			'url' => 'dQw4w9WgXcQ',
			'duration_in_seconds' => 300,
		], 1));
		$this->block_repository->save(LessonBlock::create((int) $lesson_two->get_id(), BlockType::TEXT, [
			'content' => '<p>Resumo da aula</p>',
			'min_reading_time_in_minutes' => 5,
		], 2));
		$this->block_repository->save(LessonBlock::create((int) $lesson_two->get_id(), BlockType::ATTACHMENT, [
			'filename' => 'apostila.pdf',
			'filepath' => 'https://cdn.example.com/apostila.pdf',
			'file_size' => 2048,
			'file_type' => 'application/pdf',
		], 3));

		$this->progress_repository->save(EnrollmentLessonProgress::create(
			(int) $saved_enrollment->get_id(),
			(int) $lesson_one->get_id(),
			true
		));
		$this->note_repository->save(EnrollmentLessonNote::create(
			(int) $saved_enrollment->get_id(),
			(int) $lesson_two->get_id(),
			'Minha anotação importante'
		));

		$result = $this->use_case->execute(10, (int) $course->get_id());

		$this->assertSame((int) $lesson_two->get_id(), (int) $result['active_lesson']->get_id());
		$this->assertSame((int) $lesson_one->get_id(), (int) $result['previous_lesson']->get_id());
		$this->assertNull($result['next_lesson']);
		$this->assertCount(1, $result['video_blocks']);
		$this->assertCount(1, $result['text_blocks']);
		$this->assertCount(1, $result['attachment_blocks']);
		$this->assertSame('Minha anotação importante', $result['active_lesson_note']->get_content());
		$this->assertSame(2, $result['progress']['total_lessons']);
		$this->assertSame(1, $result['progress']['completed_lessons']);
		$this->assertSame(50, $result['progress']['progress_percentage']);
	}

	/**
	 * Test requesting a nonexistent lesson throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_throws_not_found_for_invalid_requested_lesson(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso Teste', status: CourseStatus::ACTIVE));
		$enrollment = Enrollment::create(10, (int) $course->get_id(), EnrollmentOrigin::free(), EnrollmentStatus::pending_payment());
		$enrollment->activate();
		$this->enrollment_repository->save($enrollment);

		$this->expectException(NotFoundException::class);
		$this->use_case->execute(10, (int) $course->get_id(), 999);
	}

	/**
	 * Test missing active enrollment throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_throws_forbidden_without_active_enrollment(): void
	{
		$course = $this->course_repository->save(Course::create(category_id: 1, title: 'Curso Restrito', status: CourseStatus::ACTIVE));

		$this->expectException(ForbiddenException::class);
		$this->use_case->execute(10, (int) $course->get_id());
	}

	/**
	 * Test missing course throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_throws_not_found_for_missing_course(): void
	{
		$this->expectException(NotFoundException::class);
		$this->use_case->execute(10, 9999);
	}
}
