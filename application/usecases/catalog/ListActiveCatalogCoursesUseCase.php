<?php

namespace app\usecases\catalog;

use app\domain\commercial\repositories\ProductRepositoryInterface;
use app\domain\course\Category;
use app\domain\course\repositories\CategoryRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;

/**
 * Use case for listing active courses available for sale in the public catalog.
 */
class ListActiveCatalogCoursesUseCase
{
	private CourseRepositoryInterface $course_repository;
	private ProductRepositoryInterface $product_repository;
	private CategoryRepositoryInterface $category_repository;

	/**
	 * Constructor.
	 *
	 * @param CourseRepositoryInterface $course_repository
	 * @param ProductRepositoryInterface $product_repository
	 * @param CategoryRepositoryInterface $category_repository
	 */
	public function __construct(
		CourseRepositoryInterface $course_repository,
		ProductRepositoryInterface $product_repository,
		CategoryRepositoryInterface $category_repository
	)
	{
		$this->course_repository = $course_repository;
		$this->product_repository = $product_repository;
		$this->category_repository = $category_repository;
	}

	/**
	 * List eligible catalog courses with commercial product pricing and categories with active courses.
	 *
	 * @param array<string, mixed> $filters Optional filters (search, category_id, sort)
	 * @return array<string, mixed>
	 */
	public function execute(array $filters = []): array
	{
		$all_active_courses = $this->course_repository->find_active_catalog([]);
		$active_category_ids = [];
		foreach ($all_active_courses as $active_course) {
			$product = $this->product_repository->find_by_course_id((int) $active_course->get_id());
			if ($product !== null) {
				$active_category_ids[$active_course->get_category_id()] = true;
			}
		}

		$all_categories = $this->category_repository->find_all();
		$categories = array_values(array_filter(
			$all_categories,
			static fn (Category $category): bool => isset($active_category_ids[(int) $category->get_id()])
		));

		$courses = $this->course_repository->find_active_catalog($filters);
		$items = [];

		foreach ($courses as $course) {
			$product = $this->product_repository->find_by_course_id((int) $course->get_id());
			if ($product === null) {
				continue;
			}

			$items[] = [
				'course' => $course,
				'product' => $product,
			];
		}

		$sort = (string) ($filters['sort'] ?? 'recentes');
		if ($sort === 'menor-preco') {
			usort($items, static function (array $first, array $second): int {
				$price_first = $first['product']->is_free() ? 0 : ($first['product']->get_price()?->get_cents() ?? 0);
				$price_second = $second['product']->is_free() ? 0 : ($second['product']->get_price()?->get_cents() ?? 0);
				return $price_first <=> $price_second;
			});
		}

		return [
			'courses' => $items,
			'categories' => $categories,
			'total' => count($items),
		];
	}
}
