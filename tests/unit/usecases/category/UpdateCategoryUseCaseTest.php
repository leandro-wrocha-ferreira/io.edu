<?php

namespace tests\unit\usecases\category;

use app\domain\course\Category;
use app\domain\course\constants\CategoryStatus;
use app\domain\exceptions\NotFoundException;
use app\usecases\category\UpdateCategoryUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCategoryRepository;

/**
 * Unit tests for UpdateCategoryUseCase.
 */
class UpdateCategoryUseCaseTest extends TestCase
{
	private MockCategoryRepository $category_repository;
	private UpdateCategoryUseCase $use_case;

	protected function setUp(): void
	{
		$this->category_repository = new MockCategoryRepository();
		$this->use_case = new UpdateCategoryUseCase($this->category_repository);
	}

	public function test_update_category_success(): void
	{
		$created = $this->category_repository->create(Category::create('Negócios'));

		$updated = $this->use_case->execute(
			$created->get_id(),
			'Negócios & Gestão',
			CategoryStatus::INACTIVE
		);

		$this->assertSame('Negócios & Gestão', $updated->get_name());
		$this->assertSame(CategoryStatus::INACTIVE, $updated->get_status());
		$this->assertFalse($updated->is_active());
	}

	public function test_update_category_not_found_throws_not_found_exception(): void
	{
		$this->expectException(NotFoundException::class);
		$this->use_case->execute(999, 'Não Existe');
	}
}
