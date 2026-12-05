<?php

namespace tests\unit\usecases\sales;

use app\domain\commercial\Product;
use app\domain\commercial\value_objects\BillingModel;
use app\domain\commercial\value_objects\EnabledPaymentMethods;
use app\domain\commercial\value_objects\InstallmentLimit;
use app\domain\commercial\value_objects\Price;
use app\domain\course\Course;
use app\domain\course\value_objects\CourseAccessPeriod;
use app\domain\course\value_objects\CourseStatus;
use app\domain\course\value_objects\Workload;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\finance\PaymentConfiguration;
use app\domain\finance\PaymentProvider;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\sales\GetCheckoutContextUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockClassRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;
use tests\unit\mocks\repositories\MockPaymentConfigurationRepository;
use tests\unit\mocks\repositories\MockPaymentCustomerRepository;
use tests\unit\mocks\repositories\MockPaymentProviderRepository;
use tests\unit\mocks\repositories\MockProductRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Unit tests for GetCheckoutContextUseCase.
 */
class GetCheckoutContextUseCaseTest extends TestCase
{
	private MockCourseRepository $course_repository;
	private MockProductRepository $product_repository;
	private MockPaymentConfigurationRepository $config_repository;
	private MockPaymentProviderRepository $provider_repository;
	private MockClassRepository $class_repository;
	private MockPaymentCustomerRepository $customer_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockUserRepository $user_repository;
	private GetCheckoutContextUseCase $use_case;

	protected function setUp(): void
	{
		$this->course_repository = new MockCourseRepository();
		$this->product_repository = new MockProductRepository();
		$this->config_repository = new MockPaymentConfigurationRepository();
		$this->provider_repository = new MockPaymentProviderRepository();
		$this->class_repository = new MockClassRepository();
		$this->customer_repository = new MockPaymentCustomerRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->user_repository = new MockUserRepository();

		$this->use_case = new GetCheckoutContextUseCase(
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
	 * Test resolving allowed payment methods intersection for a paid course.
	 *
	 * @return void
	 */
	public function test_returns_checkout_context_with_intersected_methods(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('aluno@example.com'), 'Secret@123'));
		$provider = $this->provider_repository->save(PaymentProvider::create('Asaas', 'asaas', ['pix', 'boleto', 'credit_card'], true));
		$config = $this->config_repository->save(PaymentConfiguration::create('Config Asaas', 1, ['pix', 'credit_card'], null, true, null, null, null, null, 'Conta', 'acc_1', 'sandbox', 'Asaas', $provider->get_slug()));

		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Pago',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(10),
			is_available_for_sale: true
		));
		$this->product_repository->save(Product::create(
			$course->get_id(),
			false,
			Price::from_cents(19900),
			BillingModel::one_time(),
			new InstallmentLimit(3),
			null,
			null,
			new EnabledPaymentMethods(['pix', 'boleto']),
			$config->get_id(),
			1
		));

		$context = $this->use_case->execute($user->get_id(), $course->get_id());

		$this->assertNull($context['redirect_pending_order_id']);
		$this->assertSame(['pix'], $context['allowed_methods']);
	}

	/**
	 * Test existing pending_payment enrollment returns redirect order ID.
	 *
	 * @return void
	 */
	public function test_pending_enrollment_redirects_to_existing_order(): void
	{
		$user = $this->user_repository->save(User::create('Aluno', new Email('aluno2@example.com'), 'Secret@123'));
		$course = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Pendente',
			status: CourseStatus::ACTIVE,
			access_period: new CourseAccessPeriod(CourseAccessPeriod::TYPE_LIFETIME),
			workload: new Workload(10),
			is_available_for_sale: true
		));
		$this->product_repository->save(Product::create($course->get_id(), true));
		$this->enrollment_repository->save(Enrollment::create($user->get_id(), $course->get_id(), EnrollmentOrigin::one_time(), EnrollmentStatus::pending_payment(), null, 88));

		$context = $this->use_case->execute($user->get_id(), $course->get_id());

		$this->assertSame(88, $context['redirect_pending_order_id']);
	}
}
