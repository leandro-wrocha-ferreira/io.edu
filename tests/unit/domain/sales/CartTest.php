<?php

namespace tests\unit\domain\sales;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\sales\Cart;
use app\domain\sales\Order;
use app\domain\sales\OrderItem;
use app\domain\sales\value_objects\CartStatus;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Cart, CartItem, CartStatus, OrderItem, and multi-item Order entities.
 */
class CartTest extends TestCase
{
	/**
	 * Test CartStatus invariants and helper checks.
	 *
	 * @return void
	 */
	public function test_cart_status_value_object(): void
	{
		$active = CartStatus::active();
		$converted = CartStatus::converted();
		$abandoned = CartStatus::abandoned();

		$this->assertTrue($active->is_active());
		$this->assertTrue($converted->is_converted());
		$this->assertTrue($abandoned->is_abandoned());
		$this->assertTrue($active->equals(new CartStatus('ACTIVE')));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Invalid cart status');
		new CartStatus('invalid');
	}

	/**
	 * Test adding, updating class, removing, clearing, and converting a Cart.
	 *
	 * @return void
	 */
	public function test_cart_aggregate_lifecycle(): void
	{
		$cart = Cart::create(10);
		$this->assertTrue($cart->is_empty());

		$cart->add_item(1, 100, 5);
		$cart->add_item(1, 101, 6);
		$this->assertSame(1, $cart->count_items());
		$this->assertSame(101, $cart->find_item(1)->get_product_id());
		$this->assertSame(6, $cart->find_item(1)->get_class_id());

		$cart->update_item_class(1, 9);
		$this->assertSame(9, $cart->find_item(1)->get_class_id());

		$cart->add_item(2, 200);
		$this->assertSame(2, $cart->count_items());

		$cart->remove_item(1);
		$this->assertSame(1, $cart->count_items());
		$this->assertFalse($cart->has_item(1));

		$cart->clear();
		$this->assertTrue($cart->is_empty());

		$cart->mark_converted();
		$this->assertTrue($cart->get_status()->is_converted());
		$this->assertNotNull($cart->get_converted_at());
	}

	/**
	 * Test updating non-existent cart item throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_removing_missing_item_throws_not_found(): void
	{
		$cart = Cart::create(10);

		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('Cart item not found');

		$cart->remove_item(999);
	}

	/**
	 * Test OrderItem creation and attaching to multi-item Order with nullable course/product IDs.
	 *
	 * @return void
	 */
	public function test_order_item_and_multi_item_order(): void
	{
		$item_one = OrderItem::create(0, 10, 100, 5000, 'BRL', 3, 1, 2, ['course_title' => 'Curso 1']);
		$item_two = OrderItem::create(0, 11, 101, 7000, 'BRL', null, 2, 2, ['course_title' => 'Curso 2']);

		$order = Order::create(
			'ORD-MULTI-1',
			'idem-multi-1',
			10,
			null,
			null,
			'one_time',
			'pix',
			12000,
			'BRL',
			null,
			1,
			null,
			null,
			1,
			1,
			null,
			1,
			null,
			'asaas',
			['is_cart_checkout' => true],
			null,
			null,
			null,
			null,
			null,
			null,
			null,
			55,
			'CHK-BATCH-1',
			[$item_one, $item_two]
		);

		$this->assertNull($order->get_course_id());
		$this->assertNull($order->get_product_id());
		$this->assertSame(55, $order->get_cart_id());
		$this->assertSame('CHK-BATCH-1', $order->get_checkout_batch_reference());
		$this->assertCount(2, $order->get_items());
	}
}
