<?php

namespace app\usecases\category;

use app\domain\course\Category;
use app\domain\course\constants\CategoryStatus;
use app\domain\course\repositories\CategoryRepositoryInterface;

/**
 * Use case for creating a course category.
 */
class CreateCategoryUseCase
{
	/** @var CategoryRepositoryInterface */
	private CategoryRepositoryInterface $category_repository;

	/**
	 * Constructor.
	 *
	 * @param CategoryRepositoryInterface $category_repository
	 */
	public function __construct(CategoryRepositoryInterface $category_repository)
	{
		$this->category_repository = $category_repository;
	}

	/**
	 * Execute category creation.
	 *
	 * @param string $name Category name
	 * @param string $status Status ('active' or 'inactive')
	 * @return Category
	 */
	public function execute(string $name, string $status = CategoryStatus::ACTIVE): Category
	{
		$category = Category::create($name, $status);
		return $this->category_repository->create($category);
	}
}
