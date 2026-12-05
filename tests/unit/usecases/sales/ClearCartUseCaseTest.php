<?php

namespace tests\unit\usecases\sales;

use app\domain\exceptions\NotFoundException;
use app\domain\sales\Cart;
use app\usecases\sales\ClearCartUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCartRepository;

/**
 * Unit tests for ClearCartUseCase.
 */
class ClearCartUseCaseTest extends TestCase
{
	private MockCartRepository $cart_repository;
	private ClearCartUseCase $use_case;

	/**
	 * Set up test dependencies.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->cart_repository = new MockCartRepository();
		$this->use_case = new ClearCartUseCase($this->cart_repository);
	}

	/**
	 * Test clearing an active cart removes all items.
	 *
	 * @return void
	 */
	public function test_clears_all_items_from_active_cart(): void
	{
		$cart = Cart::create(10);
		$cart->add_item(1, 10);
		$cart->add_item(2, 20);
		$this->cart_repository->save($cart);

		$cleared = $this->use_case->execute(10);

		$this->assertNotNull($cleared);
		$this->assertTrue($cleared->is_empty());
		$this->assertSame(0, $this->cart_repository->find_active_by_user(10)->count_items());
	}

	/**
	 * Test clearing when no cart exists returns null safely.
	 *
	 * @return void
	 */
	public function test_clearing_non_existent_cart_returns_null(): void
	{
		$this->assertNull($this->use_case->execute(10));
	}

	/**
	 * Test invalid user ID throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_invalid_user_id_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('User not found');

		$this->use_case->execute(0);
	}
}
