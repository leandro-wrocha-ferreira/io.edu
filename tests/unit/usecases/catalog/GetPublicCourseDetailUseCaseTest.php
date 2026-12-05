<?php

namespace tests\unit\usecases\catalog;

use app\domain\commercial\Product;
use app\domain\course\Category;
use app\domain\course\Course;
use app\domain\course\CourseLesson;
use app\domain\course\CourseModule;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\exceptions\NotFoundException;
use app\usecases\catalog\GetPublicCourseDetailUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCategoryRepository;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockProductRepository;

/**
 * Unit tests for GetPublicCourseDetailUseCase.
 */
class GetPublicCourseDetailUseCaseTest extends TestCase
{
	private MockCourseRepository $course_repository;
	private MockProductRepository $product_repository;
	private MockCategoryRepository $category_repository;
	private MockCourseModuleRepository $module_repository;
	private MockCourseLessonRepository $lesson_repository;
	private MockClassRepository $class_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private GetPublicCourseDetailUseCase $use_case;

	protected function setUp(): void
	{
		$this->course_repository = new MockCourseRepository();
		$this->product_repository = new MockProductRepository();
		$this->category_repository = new MockCategoryRepository();
		$this->module_repository = new MockCourseModuleRepository();
		$this->lesson_repository = new MockCourseLessonRepository();
		$this->class_repository = new MockClassRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->use_case = new GetPublicCourseDetailUseCase(
			$this->course_repository,
			$this->product_repository,
			$this->category_repository,
			$this->module_repository,
			$this->lesson_repository,
			$this->class_repository,
			$this->enrollment_repository
		);
	}

	/**
	 * Test retrieving public course detail with published syllabus.
	 *
	 * @return void
	 */
	public function test_returns_public_course_detail(): void
	{
		$cat = $this->category_repository->save(Category::create('Tech'));
		$course = $this->course_repository->save(Course::create(
			category_id: $cat->get_id(),
			title: 'Curso Completo',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(10),
			is_available_for_sale: true
		));
		$this->product_repository->save(Product::create($course->get_id(), true));
		$module = $this->module_repository->save(CourseModule::create($course->get_id(), 'Mod 1', null, 1, 'published'));
		$this->lesson_repository->save(CourseLesson::create($module->get_id(), 'Aula 1', null, 1, 'published'));

		$detail = $this->use_case->execute($course->get_id());

		$this->assertSame('Curso Completo', $detail['course']->get_title());
		$this->assertSame(1, $detail['total_modules']);
		$this->assertSame(1, $detail['total_lessons']);
	}

	/**
	 * Test inactive or unavailable course throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_unavailable_course_throws_not_found(): void
	{
		$course = $this->course_repository->save(Course::create(1, 'Curso Indisponível'));
		$this->product_repository->save(Product::create($course->get_id(), true));

		$this->expectException(NotFoundException::class);
		$this->use_case->execute($course->get_id());
	}
}
