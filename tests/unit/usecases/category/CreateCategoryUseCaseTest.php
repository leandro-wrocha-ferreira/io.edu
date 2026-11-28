<?php

namespace tests\unit\usecases\category;

use app\domain\course\constants\CategoryStatus;
use app\usecases\category\CreateCategoryUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCategoryRepository;

/**
 * Unit tests for CreateCategoryUseCase.
 */
class CreateCategoryUseCaseTest extends TestCase
{
	private MockCategoryRepository $category_repository;
	private CreateCategoryUseCase $use_case;

	protected function setUp(): void
	{
		$this->category_repository = new MockCategoryRepository();
		$this->use_case = new CreateCategoryUseCase($this->category_repository);
	}

	public function test_create_category_success(): void
	{
		$category = $this->use_case->execute('Tecnologia', CategoryStatus::ACTIVE);

		$this->assertSame('Tecnologia', $category->get_name());
		$this->assertTrue($category->is_active());
		$this->assertNotNull($category->get_id());
	}

	public function test_create_inactive_category_success(): void
	{
		$category = $this->use_case->execute('Design Gráfico', CategoryStatus::INACTIVE);

		$this->assertSame('Design Gráfico', $category->get_name());
		$this->assertSame(CategoryStatus::INACTIVE, $category->get_status());
		$this->assertFalse($category->is_active());
	}
}
