<?php

namespace tests\unit\usecases\sales;

use app\domain\commercial\Product;
use app\domain\commercial\value_objects\BillingModel;
use app\domain\commercial\value_objects\EnabledPaymentMethods;
use app\domain\commercial\value_objects\InstallmentLimit;
use app\domain\commercial\value_objects\Price;
use app\domain\commercial\value_objects\SubscriptionInterval;
use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\finance\PaymentConfiguration;
use app\domain\finance\PaymentProvider;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\domain\sales\Cart;
use app\usecases\sales\GetCartContextUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCartRepository;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockPaymentConfigurationRepository;
use tests\unit\mocks\repositories\MockPaymentCustomerRepository;
use tests\unit\mocks\repositories\MockPaymentProviderRepository;
use tests\unit\mocks\repositories\MockProductRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for GetCartContextUseCase.
 */
class GetCartContextUseCaseTest extends TestCase
{
	private MockCartRepository $cart_repository;
	private MockCourseRepository $course_repository;
	private MockProductRepository $product_repository;
	private MockPaymentConfigurationRepository $config_repository;
	private MockPaymentProviderRepository $provider_repository;
	private MockClassRepository $class_repository;
	private MockPaymentCustomerRepository $customer_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockUserRepository $user_repository;
	private GetCartContextUseCase $use_case;

	/**
	 * Set up test dependencies.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->cart_repository = new MockCartRepository();
		$this->course_repository = new MockCourseRepository();
		$this->product_repository = new MockProductRepository();
		$this->config_repository = new MockPaymentConfigurationRepository();
		$this->provider_repository = new MockPaymentProviderRepository();
		$this->class_repository = new MockClassRepository();
		$this->customer_repository = new MockPaymentCustomerRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->user_repository = new MockUserRepository();

		$this->use_case = new GetCartContextUseCase(
			$this->cart_repository,
			$this->course_repository,
			$this->product_repository,
			$this->config_repository,
			$this->provider_repository,
			$this->class_repository,
			$this->customer_repository,
			$this->enrollment_repository,
			$this->user_repository
		);
	}

	/**
	 * Test empty cart returns zeroed summary context.
	 *
	 * @return void
	 */
	public function test_returns_empty_context_when_user_has_no_active_cart(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('empty@example.com'), 'Secret@123'));

		$context = $this->use_case->execute($user->get_id());

		$this->assertSame([], $context['items']);
		$this->assertSame(0, $context['subtotal_in_cents']);
		$this->assertFalse($context['has_paid_items']);
	}

	/**
	 * Test unknown user throws NotFoundException.
	 *
	 * @return void
	 */
	public function test_unknown_user_throws_not_found(): void
	{
		$this->expectException(NotFoundException::class);
		$this->expectExceptionMessage('User not found');

		$this->use_case->execute(99999);
	}

	/**
	 * Test cart context calculates subtotal, grouping, payment method intersection, and min installments.
	 *
	 * @return void
	 */
	public function test_builds_enriched_context_with_intersection_and_installment_limit(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('ctx@example.com'), 'Secret@123'));
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix', 'boleto', 'credit_card'], true));
		$config = $this->config_repository->save(PaymentConfiguration::create(
			'Asaas Config',
			1,
			['pix', 'credit_card'],
			null,
			true,
			null,
			null,
			null,
			null,
			'Conta',
			'acc_1',
			'sandbox',
			'Asaas',
			$provider->get_slug()
		));

		$course_one = $this->create_course('Curso 1');
		$product_one = $this->product_repository->save(Product::create(
			$course_one->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(6),
			null,
			null,
			new EnabledPaymentMethods(['pix', 'credit_card']),
			$config->get_id(),
			1
		));

		$course_two = $this->create_course('Curso 2');
		$product_two = $this->product_repository->save(Product::create(
			$course_two->get_id(),
			false,
			Price::from_cents(25000),
			BillingModel::one_time(),
			new InstallmentLimit(3),
			null,
			null,
			new EnabledPaymentMethods(['credit_card', 'boleto']),
			$config->get_id(),
			1
		));

		$cart = Cart::create($user->get_id());
		$cart->add_item($course_one->get_id(), $product_one->get_id());
		$cart->add_item($course_two->get_id(), $product_two->get_id());
		$this->cart_repository->save($cart);

		$context = $this->use_case->execute($user->get_id());

		$this->assertSame(35000, $context['subtotal_in_cents']);
		$this->assertSame(['credit_card'], $context['allowed_methods']);
		$this->assertSame(3, $context['max_installments']);
		$this->assertTrue($context['has_paid_items']);
		$this->assertFalse($context['has_subscription_items']);
		$this->assertCount(1, $context['groups']);
		$this->assertCount(2, $context['items']);
	}

	/**
	 * Test incompatible payment methods throw ValidationException in strict mode and signal flag in non-strict mode.
	 *
	 * @return void
	 */
	public function test_incompatible_payment_methods_throw_validation_and_signal_non_strict(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('incompat@example.com'), 'Secret@123'));
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix', 'boleto', 'credit_card'], true));
		$config = $this->config_repository->save(PaymentConfiguration::create(
			'Asaas Config',
			1,
			['pix', 'credit_card'],
			null,
			true,
			null,
			null,
			null,
			null,
			'Conta',
			'acc_1',
			'sandbox',
			'Asaas',
			$provider->get_slug()
		));

		$course_one = $this->create_course('Curso PIX');
		$product_one = $this->product_repository->save(Product::create(
			$course_one->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(1),
			null,
			null,
			new EnabledPaymentMethods(['pix']),
			$config->get_id(),
			1
		));

		$course_two = $this->create_course('Curso Cartão');
		$product_two = $this->product_repository->save(Product::create(
			$course_two->get_id(),
			false,
			Price::from_cents(20000),
			BillingModel::one_time(),
			new InstallmentLimit(3),
			null,
			null,
			new EnabledPaymentMethods(['credit_card']),
			$config->get_id(),
			1
		));

		$cart = Cart::create($user->get_id());
		$cart->add_item($course_one->get_id(), $product_one->get_id());
		$cart->add_item($course_two->get_id(), $product_two->get_id());
		$this->cart_repository->save($cart);

		$non_strict = $this->use_case->execute($user->get_id(), false);
		$this->assertFalse($non_strict['payment_compatible']);
		$this->assertSame('Cart items do not share a compatible payment method', $non_strict['payment_incompatibility_message']);

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Cart items do not share a compatible payment method');

		$this->use_case->execute($user->get_id());
	}

	/**
	 * Test presence of subscription item restricts max installments to 1.
	 *
	 * @return void
	 */
	public function test_subscription_item_limits_installments_to_one(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('sub@example.com'), 'Secret@123'));
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['credit_card'], true));
		$config = $this->config_repository->save(PaymentConfiguration::create(
			'Asaas Config',
			1,
			['credit_card'],
			null,
			true,
			null,
			null,
			null,
			null,
			'Conta',
			'acc_1',
			'sandbox',
			'Asaas',
			$provider->get_slug()
		));

		$course_one = $this->create_course('Curso Avulso');
		$product_one = $this->product_repository->save(Product::create(
			$course_one->get_id(),
			false,
			Price::from_cents(10000),
			BillingModel::one_time(),
			new InstallmentLimit(6),
			null,
			null,
			new EnabledPaymentMethods(['credit_card']),
			$config->get_id(),
			1
		));

		$course_two = $this->create_course('Curso Assinatura');
		$product_two = $this->product_repository->save(Product::create(
			$course_two->get_id(),
			false,
			Price::from_cents(5000),
			BillingModel::subscription(),
			new InstallmentLimit(1),
			SubscriptionInterval::monthly(),
			null,
			new EnabledPaymentMethods(['credit_card']),
			$config->get_id(),
			1
		));

		$cart = Cart::create($user->get_id());
		$cart->add_item($course_one->get_id(), $product_one->get_id());
		$cart->add_item($course_two->get_id(), $product_two->get_id());
		$this->cart_repository->save($cart);

		$context = $this->use_case->execute($user->get_id());

		$this->assertTrue($context['has_subscription_items']);
		$this->assertSame(1, $context['max_installments']);
		$this->assertCount(2, $context['groups']);
	}

	/**
	 * Create an active course available for sale.
	 *
	 * @param string $title Course title
	 * @return Course
	 */
	private function create_course(string $title): Course
	{
		return $this->course_repository->save(Course::create(
			category_id: 1,
			title: $title,
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			is_available_for_sale: true
		));
	}
}
