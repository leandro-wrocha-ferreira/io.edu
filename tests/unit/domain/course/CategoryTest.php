<?php

namespace tests\unit\domain\course;

use app\domain\course\Category;
use app\domain\course\constants\CategoryStatus;
use app\domain\exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Category domain entity.
 */
class CategoryTest extends TestCase
{
	public function test_create_category_with_valid_data(): void
	{
		$category = Category::create('Tecnologia', CategoryStatus::ACTIVE, 1);

		$this->assertSame(1, $category->get_id());
		$this->assertSame('Tecnologia', $category->get_name());
		$this->assertSame(CategoryStatus::ACTIVE, $category->get_status());
		$this->assertTrue($category->is_active());
		$this->assertFalse($category->is_deleted());
		$this->assertNotNull($category->get_created_at());
	}

	public function test_empty_name_throws_exception(): void
	{
		$this->expectException(ValidationException::class);
		Category::create('   ');
	}

	public function test_invalid_status_throws_exception(): void
	{
		$this->expectException(ValidationException::class);
		Category::create('Tecnologia', 'unknown_status');
	}

	public function test_mutators_and_state_transitions(): void
	{
		$category = Category::create('Design');

		$category->set_name('Design & UX');
		$this->assertSame('Design & UX', $category->get_name());

		$category->deactivate();
		$this->assertFalse($category->is_active());
		$this->assertSame(CategoryStatus::INACTIVE, $category->get_status());

		$category->activate();
		$this->assertTrue($category->is_active());
		$this->assertSame(CategoryStatus::ACTIVE, $category->get_status());

		$category->delete();
		$this->assertTrue($category->is_deleted());
		$this->assertFalse($category->is_active());
		$this->assertNotNull($category->get_deleted_at());
	}

	public function test_set_empty_name_throws_exception(): void
	{
		$category = Category::create('Design');
		$this->expectException(ValidationException::class);
		$category->set_name('   ');
	}

	public function test_set_invalid_status_throws_exception(): void
	{
		$category = Category::create('Design');
		$this->expectException(ValidationException::class);
		$category->set_status('invalid');
	}
}
