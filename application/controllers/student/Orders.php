<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\factories\LibraryFactory;
use app\factories\ModelFactory;
use app\infrastructure\logging\Ci3PsrLogger;
use app\infrastructure\payment\ProvidersSdkGatewayAdapter;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use app\usecases\sales\GetStudentOrderDetailUseCase;
use app\usecases\sales\ListStudentOrdersUseCase;
use app\usecases\sales\SyncOrderPaymentStatusUseCase;

/**
 * Orders Controller (Student Area)
 *
 * Displays student order history, order payment details (PIX/Boleto/Card),
 * and JSON status polling synchronized with providers-sdk.
 */
class Orders extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * List authenticated student's orders.
	 *
	 * @return void
	 */
	public function index()
	{
		$user_id = (int) $this->session->userdata('user_id');

		$use_case = new ListStudentOrdersUseCase(
			ModelFactory::make('order_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('charge_model')
		);
		$orders = $use_case->execute($user_id);

		$data = [
			'title' => 'Meus Pedidos — ' . get_institution_name(),
			'page_name' => 'student/orders/index',
			'orders' => $orders,
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Display single order payment instructions and enrollment status.
	 *
	 * @param int $order_id Order ID
	 * @return void
	 */
	public function detail(int $order_id)
	{
		$user_id = (int) $this->session->userdata('user_id');
		$is_admin = (bool) $this->session->userdata('is_admin');

		$use_case = new GetStudentOrderDetailUseCase(
			ModelFactory::make('order_model'),
			ModelFactory::make('charge_model'),
			ModelFactory::make('subscription_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('enrollment_model')
		);
		$detail = $use_case->execute($order_id, $user_id, $is_admin);

		$data = [
			'title' => 'Pedido #' . $detail['order']->get_reference_id() . ' — ' . get_institution_name(),
			'page_name' => 'student/orders/detail',
			'page_js' => 'student/order-detail.js',
			'order' => $detail['order'],
			'course' => $detail['course'],
			'courses' => $detail['courses'],
			'courses_by_id' => $detail['courses_by_id'],
			'order_items' => $detail['order_items'],
			'charges' => $detail['charges'],
			'subscription' => $detail['subscription'],
			'enrollment' => $detail['enrollment'],
			'enrollments' => $detail['enrollments'],
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * JSON polling endpoint to synchronize pending order status with gateway.
	 *
	 * @param int $order_id Order ID
	 * @return void
	 */
	public function status(int $order_id)
	{
		$user_id = (int) $this->session->userdata('user_id');
		$is_admin = (bool) $this->session->userdata('is_admin');

		$enrollment_model = ModelFactory::make('enrollment_model');
		$course_model = ModelFactory::make('course_model');
		$gateway_adapter = new ProvidersSdkGatewayAdapter(
			LibraryFactory::make('credential_encryption_library'),
			new Ci3PsrLogger()
		);

		$use_case = new SyncOrderPaymentStatusUseCase(
			ModelFactory::make('transaction_model'),
			ModelFactory::make('order_model'),
			ModelFactory::make('charge_model'),
			ModelFactory::make('subscription_model'),
			ModelFactory::make('subscription_cycle_model'),
			$enrollment_model,
			ModelFactory::make('payment_account_model'),
			ModelFactory::make('payment_credential_model'),
			ModelFactory::make('payment_provider_model'),
			$gateway_adapter,
			new ActivateEnrollmentUseCase($enrollment_model, $course_model),
			new UpdateEnrollmentStatusUseCase($enrollment_model)
		);

		$result = $use_case->execute($order_id, $user_id, $is_admin);

		json_response([
			'order_id' => $result['order']->get_id(),
			'order_status' => (string) $result['order']->get_status(),
			'enrollment_status' => $result['enrollment'] ? (string) $result['enrollment']->get_status() : null,
			'is_enrollment_active' => $result['enrollment'] ? $result['enrollment']->is_currently_active() : false,
		]);
	}
}
