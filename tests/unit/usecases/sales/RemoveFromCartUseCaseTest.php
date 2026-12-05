<?php

namespace tests\unit\usecases\sales;

use app\domain\exceptions\NotFoundException;
use app\domain\sales\Cart;
use app\usecases\sales\RemoveFromCartUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCartRepository;

/**
 * Unit tests for RemoveFromCartUseCase.
 */
class RemoveFromCartUseCaseTest extends TestCase
{
	private MockCartRepository $cart_repository;
	private RemoveFromCartUseCase $use_case;

	/**
	 * Set up test dependencies.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->cart_repository = new MockCartRepository();
		$this->use_case = new RemoveFromCartUseCase($this->cart_repository);
	}

	/**
	 * Test removing an existing item from active cart leaves remaining items intact.
	 *
	 * @return void
	 */
	public function test_removes_existing_course_from_cart(): void
	{
		$cart = Cart::create(10);
		$cart->add_item(1, 10);
		$cart->add_item(2, 20);
		$this->cart_repository->save($cart);

		$updated = $this->use_case->execute(10, 1);

		$this->assertSame(1, $updated->count_items());
		$this->assertFalse($updated->has_item(1));
		$this->assertTrue($updated->has_item(2));
	}

	/**
	 * Test removing non-existent course throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_removing_missing_item_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Cart item not found');

		$this->use_case->execute(10, 999);
	}
}
