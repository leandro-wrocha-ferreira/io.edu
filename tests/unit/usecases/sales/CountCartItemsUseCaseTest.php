<?php

namespace tests\unit\usecases\sales;

use app\domain\sales\Cart;
use app\usecases\sales\CountCartItemsUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCartRepository;

/**
 * Unit tests for CountCartItemsUseCase.
 */
class CountCartItemsUseCaseTest extends TestCase
{
	private MockCartRepository $cart_repository;
	private CountCartItemsUseCase $use_case;

	/**
	 * Set up test dependencies.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->cart_repository = new MockCartRepository();
		$this->use_case = new CountCartItemsUseCase($this->cart_repository);
	}

	/**
	 * Test counting items in active cart returns accurate item count.
	 *
	 * @return void
	 */
	public function test_returns_active_cart_item_count(): void
	{
		$cart = Cart::create(10);
		$cart->add_item(1, 10);
		$cart->add_item(2, 20);
		$this->cart_repository->save($cart);

		$this->assertSame(2, $this->use_case->execute(10));
		$this->assertSame(0, $this->use_case->execute(99));
		$this->assertSame(0, $this->use_case->execute(0));
	}
}
