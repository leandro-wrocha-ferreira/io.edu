<?php

namespace tests\unit\usecases\enrollment;

use app\domain\course\Course;
use app\domain\course\CourseLesson;
use app\domain\course\CourseModule;
use app\domain\course\LessonBlock;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\course_class\CourseClass;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\exceptions\ConflictException;
use app\usecases\enrollment\CreateEnrollmentWithSnapshotUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentCurriculumSnapshotRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockLessonBlockRepository;

/**
 * Unit tests for CreateEnrollmentWithSnapshotUseCase.
 */
class CreateEnrollmentWithSnapshotUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private MockEnrollmentCurriculumSnapshotRepository $snapshot_repository;
	private MockCourseRepository $course_repository;
	private MockClassRepository $class_repository;
	private MockCourseModuleRepository $module_repository;
	private MockCourseLessonRepository $lesson_repository;
	private MockLessonBlockRepository $block_repository;
	private CreateEnrollmentWithSnapshotUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->snapshot_repository = new MockEnrollmentCurriculumSnapshotRepository();
		$this->course_repository = new MockCourseRepository();
		$this->class_repository = new MockClassRepository();
		$this->module_repository = new MockCourseModuleRepository();
		$this->lesson_repository = new MockCourseLessonRepository();
		$this->block_repository = new MockLessonBlockRepository();

		$this->use_case = new CreateEnrollmentWithSnapshotUseCase(
			$this->enrollment_repository,
			$this->snapshot_repository,
			$this->course_repository,
			$this->class_repository,
			$this->module_repository,
			$this->lesson_repository,
			$this->block_repository
		);
	}

	/**
	 * Test that snapshot captures only published modules, published lessons, and required blocks.
	 *
	 * @return void
	 */
	public function test_captures_only_published_mandatory_content_snapshot(): void
	{
		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso DDD-Lite',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(20),
			video_min_completion_percentage: 80,
			is_available_for_sale: true
		));

		$pub_module = $this->module_repository->save(CourseModule::create($course->get_id(), 'Módulo Publicado', null, 1, 'published'));
		$draft_module = $this->module_repository->save(CourseModule::create($course->get_id(), 'Módulo Rascunho', null, 2, 'draft'));

		$pub_lesson_with_req = $this->lesson_repository->save(CourseLesson::create($pub_module->get_id(), 'Aula Obrigatória', null, 1, 'published'));
		$pub_lesson_optional_only = $this->lesson_repository->save(CourseLesson::create($pub_module->get_id(), 'Aula Opcional', null, 2, 'published'));
		$draft_lesson = $this->lesson_repository->save(CourseLesson::create($pub_module->get_id(), 'Aula Rascunho', null, 3, 'draft'));
		$lesson_in_draft_mod = $this->lesson_repository->save(CourseLesson::create($draft_module->get_id(), 'Aula em Rascunho', null, 1, 'published'));

		$this->block_repository->save(LessonBlock::create($pub_lesson_with_req->get_id(), 'video', ['title' => 'Vídeo Principal', 'url' => 'https://example.com/v1'], 1, true));
		$this->block_repository->save(LessonBlock::create($pub_lesson_with_req->get_id(), 'text', ['title' => 'Leitura Extra', 'content' => 'Texto'], 2, false));
		$this->block_repository->save(LessonBlock::create($pub_lesson_optional_only->get_id(), 'text', ['title' => 'Apenas Opcional', 'content' => 'Texto'], 1, false));
		$this->block_repository->save(LessonBlock::create($draft_lesson->get_id(), 'video', ['title' => 'Vídeo Rascunho', 'url' => 'https://example.com/v2'], 1, true));
		$this->block_repository->save(LessonBlock::create($lesson_in_draft_mod->get_id(), 'video', ['title' => 'Vídeo Mod Rascunho', 'url' => 'https://example.com/v3'], 1, true));

		$result = $this->use_case->execute(10, $course->get_id(), EnrollmentOrigin::free(), null, null, null, true);
		$snapshot = $result['snapshot'];
		$tree = $snapshot->get_curriculum_snapshot();

		$this->assertTrue($result['enrollment']->is_currently_active());
		$this->assertSame(1, $snapshot->get_total_required_modules());
		$this->assertSame(1, $snapshot->get_total_required_lessons());
		$this->assertSame(1, $snapshot->get_total_required_blocks());
		$this->assertCount(1, $tree['modules']);
		$this->assertSame('Módulo Publicado', $tree['modules'][0]['title']);
		$this->assertSame('Aula Obrigatória', $tree['modules'][0]['lessons'][0]['title']);
		$this->assertSame(80, $tree['modules'][0]['lessons'][0]['blocks'][0]['min_completion_percentage']);
	}

	/**
	 * Test that course without required blocks still generates an empty valid snapshot.
	 *
	 * @return void
	 */
	public function test_course_without_required_blocks_generates_empty_snapshot(): void
	{
		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Livre',
			status: CourseStatus::ACTIVE
		));

		$result = $this->use_case->execute(11, $course->get_id(), EnrollmentOrigin::one_time(), null, 55, null, false);

		$this->assertSame(0, $result['snapshot']->get_total_required_modules());
		$this->assertSame(0, $result['snapshot']->get_total_required_blocks());
		$this->assertSame('pending_payment', (string) $result['enrollment']->get_status());
	}

	/**
	 * Test that full limited class throws ConflictException.
	 *
	 * @return void
	 */
	public function test_limited_full_class_throws_conflict(): void
	{
		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Turma Lotada',
			status: CourseStatus::ACTIVE
		));
		$course_class = $this->class_repository->save(CourseClass::create(
			$course->get_id(),
			'Turma A',
			null,
			new ClassStatus(ClassStatus::OPEN_ENROLLMENT),
			new EnrollmentLimit(EnrollmentLimit::TYPE_LIMITED, 1)
		));

		$this->use_case->execute(1, $course->get_id(), EnrollmentOrigin::free(), $course_class->get_id(), null, null, true);

		$this->expectException(ConflictException::class);
		$this->expectExceptionMessage('Selected class has reached maximum student capacity');

		$this->use_case->execute(2, $course->get_id(), EnrollmentOrigin::free(), $course_class->get_id(), null, null, true);
	}
}
