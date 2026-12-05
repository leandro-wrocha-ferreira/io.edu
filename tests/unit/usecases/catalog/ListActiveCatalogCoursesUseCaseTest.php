<?php

namespace tests\unit\usecases\catalog;

use app\domain\commercial\Product;
use app\domain\commercial\value_objects\Price;
use app\domain\course\Category;
use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\usecases\catalog\ListActiveCatalogCoursesUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCategoryRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockProductRepository;

/**
 * Unit tests for ListActiveCatalogCoursesUseCase.
 */
class ListActiveCatalogCoursesUseCaseTest extends TestCase
{
	private MockCourseRepository $course_repository;
	private MockProductRepository $product_repository;
	private MockCategoryRepository $category_repository;
	private ListActiveCatalogCoursesUseCase $use_case;

	protected function setUp(): void
	{
		$this->course_repository = new MockCourseRepository();
		$this->product_repository = new MockProductRepository();
		$this->category_repository = new MockCategoryRepository();
		$this->use_case = new ListActiveCatalogCoursesUseCase(
			$this->course_repository,
			$this->product_repository,
			$this->category_repository
		);
	}

	/**
	 * Test listing only active courses available for sale sorted by lowest price.
	 *
	 * @return void
	 */
	public function test_lists_active_catalog_courses_sorted_by_price(): void
	{
		$cat = $this->category_repository->save(Category::create('Tech'));
		$empty_cat = $this->category_repository->save(Category::create('Categoria Vazia'));
		$draft_only_cat = $this->category_repository->save(Category::create('Categoria Só Rascunho'));

		$course_paid = $this->course_repository->save(Course::create(
			category_id: $cat->get_id(),
			title: 'Curso Pago',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(10),
			is_available_for_sale: true
		));
		$this->product_repository->save(Product::create($course_paid->get_id(), false, Price::from_cents(19900)));

		$course_free = $this->course_repository->save(Course::create(
			category_id: $cat->get_id(),
			title: 'Curso Grátis',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(5),
			is_available_for_sale: true
		));
		$this->product_repository->save(Product::create($course_free->get_id(), true));

		$course_draft = $this->course_repository->save(Course::create($draft_only_cat->get_id(), 'Curso Rascunho'));
		$this->product_repository->save(Product::create($course_draft->get_id(), true));

		$result = $this->use_case->execute(['sort' => 'menor-preco']);

		$this->assertSame(2, $result['total']);
		$this->assertSame('Curso Grátis', $result['courses'][0]['course']->get_title());
		$this->assertSame('Curso Pago', $result['courses'][1]['course']->get_title());
		$this->assertCount(1, $result['categories']);
		$this->assertSame($cat->get_id(), $result['categories'][0]->get_id());
		$this->assertNotSame($empty_cat->get_id(), $result['categories'][0]->get_id());
	}
}
