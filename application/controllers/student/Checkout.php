<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\factories\LibraryFactory;
use app\factories\ModelFactory;
use app\infrastructure\address\ViaCepLookupAdapter;
use app\infrastructure\logging\Ci3PsrLogger;
use app\infrastructure\payment\ProvidersSdkGatewayAdapter;
use app\usecases\address\LookupPostalCodeUseCase;
use app\usecases\address\SaveManualPostalCodeUseCase;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\CreateEnrollmentWithSnapshotUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use app\usecases\sales\CheckoutCartUseCase;
use app\usecases\sales\CheckoutCourseUseCase;
use app\usecases\sales\GetCartContextUseCase;
use app\usecases\sales\GetCheckoutContextUseCase;

/**
 * Checkout Controller (Student Area)
 *
 * Handles both consolidated shopping cart checkout (aluno/checkout) and
 * single-course quick checkout (aluno/checkout/(:num)) via providers-sdk.
 */
class Checkout extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Display consolidated cart checkout form or process multi-item checkout submission.
	 *
	 * @return void
	 */
	public function cart()
	{
		$user_id = (int) $this->session->userdata('user_id');

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('idempotency_key', 'Chave de Idempotência', 'required|trim');
			$has_paid_items = $this->input->post('has_paid_items') === '1';

			if ($has_paid_items) {
				$this->form_validation->set_rules('payment_method', 'Forma de Pagamento', 'required|trim');
				$this->form_validation->set_rules('document', 'CPF/CNPJ', 'required|trim');
			}

			if ($this->form_validation->run() === TRUE) {
				$raw_postal_code = (string) ($this->input->post('postal_code') ?? '');
				if (trim($raw_postal_code) !== '') {
					$save_cep_use_case = new SaveManualPostalCodeUseCase(ModelFactory::make('postal_code_model'));
					$save_cep_use_case->execute(
						$raw_postal_code,
						$this->input->post('street'),
						$this->input->post('neighborhood'),
						$this->input->post('city'),
						$this->input->post('state')
					);
				}

				$checkout_use_case = $this->_build_cart_checkout_use_case();
				$result = $checkout_use_case->execute($user_id, [
					'idempotency_key' => $this->input->post('idempotency_key'),
					'payment_method' => $this->input->post('payment_method'),
					'installments' => $this->input->post('installments') ?? 1,
					'document' => $this->input->post('document'),
					'mobile_phone' => $this->input->post('mobile_phone'),
					'postal_code' => $this->input->post('postal_code'),
					'street' => $this->input->post('street'),
					'address_number' => $this->input->post('address_number'),
					'address_complement' => $this->input->post('address_complement'),
					'neighborhood' => $this->input->post('neighborhood'),
					'card_holder_name' => $this->input->post('card_holder_name'),
					'card_number' => $this->input->post('card_number'),
					'card_expiry_month' => $this->input->post('card_expiry_month'),
					'card_expiry_year' => $this->input->post('card_expiry_year'),
					'card_cvv' => $this->input->post('card_cvv'),
					'remote_ip' => $this->input->ip_address(),
				]);

				$orders = $result['orders'];
				if (count($orders) === 1) {
					$this->session->set_flashdata('success', 'Pedido registrado com sucesso.');
					redirect('aluno/pedidos/' . $orders[0]->get_id());
				}

				$this->session->set_flashdata(
					'success',
					count($orders) . ' pedidos registrados com sucesso no lote ' . $result['checkout_batch_reference'] . '.'
				);
				redirect('aluno/pedidos');
			}
		}

		$context = $this->_build_cart_context_use_case()->execute($user_id, true);
		if (empty($context['items'])) {
			$this->session->set_flashdata('info', 'Seu carrinho está vazio. Adicione cursos antes de finalizar o checkout.');
			redirect('aluno/carrinho');
		}

		$data = [
			'title' => 'Finalizar Carrinho — ' . get_institution_name(),
			'page_name' => 'student/checkout',
			'page_js' => 'student/checkout.js',
			'is_cart_checkout' => true,
			'cart_context' => $context,
			'user' => $context['user'],
			'allowed_methods' => $context['allowed_methods'],
			'billing_profile' => $context['billing_profile'],
			'has_paid_items' => $context['has_paid_items'],
			'has_subscription_items' => $context['has_subscription_items'],
			'max_installments' => $context['max_installments'],
			'one_time_paid_total_in_cents' => $context['one_time_paid_total_in_cents'],
			'subtotal_in_cents' => $context['subtotal_in_cents'],
			'idempotency_key' => $this->_generate_idempotency_key(),
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Display single-course checkout form or process direct quick checkout POST submission.
	 *
	 * @param int $course_id Course ID
	 * @return void
	 */
	public function index(int $course_id)
	{
		$user_id = (int) $this->session->userdata('user_id');

		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('idempotency_key', 'Chave de Idempotência', 'required|trim');
			$is_free_request = $this->input->post('is_free') === '1';

			if (!$is_free_request) {
				$this->form_validation->set_rules('payment_method', 'Forma de Pagamento', 'required|trim');
				$this->form_validation->set_rules('document', 'CPF/CNPJ', 'required|trim');
			}

			if ($this->form_validation->run() === TRUE) {
				$raw_postal_code = (string) ($this->input->post('postal_code') ?? '');
				if (trim($raw_postal_code) !== '') {
					$save_cep_use_case = new SaveManualPostalCodeUseCase(ModelFactory::make('postal_code_model'));
					$save_cep_use_case->execute(
						$raw_postal_code,
						$this->input->post('street'),
						$this->input->post('neighborhood'),
						$this->input->post('city'),
						$this->input->post('state')
					);
				}

				$checkout_use_case = $this->_build_checkout_use_case();
				$result = $checkout_use_case->execute($user_id, $course_id, [
					'idempotency_key' => $this->input->post('idempotency_key'),
					'class_id' => $this->input->post('class_id'),
					'payment_method' => $this->input->post('payment_method'),
					'installments' => $this->input->post('installments') ?? 1,
					'document' => $this->input->post('document'),
					'mobile_phone' => $this->input->post('mobile_phone'),
					'postal_code' => $this->input->post('postal_code'),
					'street' => $this->input->post('street'),
					'address_number' => $this->input->post('address_number'),
					'address_complement' => $this->input->post('address_complement'),
					'neighborhood' => $this->input->post('neighborhood'),
					'card_holder_name' => $this->input->post('card_holder_name'),
					'card_number' => $this->input->post('card_number'),
					'card_expiry_month' => $this->input->post('card_expiry_month'),
					'card_expiry_year' => $this->input->post('card_expiry_year'),
					'card_cvv' => $this->input->post('card_cvv'),
					'remote_ip' => $this->input->ip_address(),
				]);

				$order = $result['order'];
				$this->session->set_flashdata('success', 'Pedido registrado com sucesso.');
				redirect('aluno/pedidos/' . $order->get_id());
			}
		}

		$context_use_case = new GetCheckoutContextUseCase(
			ModelFactory::make('course_model'),
			ModelFactory::make('product_model'),
			ModelFactory::make('payment_configuration_model'),
			ModelFactory::make('payment_provider_model'),
			ModelFactory::make('course_class_model'),
			ModelFactory::make('payment_customer_model'),
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('user_model')
		);
		$context = $context_use_case->execute($user_id, $course_id);

		if (!empty($context['redirect_pending_order_id'])) {
			redirect('aluno/pedidos/' . (int) $context['redirect_pending_order_id']);
		}

		$data = [
			'title' => 'Finalizar Matrícula — ' . $context['course']->get_title(),
			'page_name' => 'student/checkout',
			'page_js' => 'student/checkout.js',
			'is_cart_checkout' => false,
			'user' => $context['user'],
			'course' => $context['course'],
			'product' => $context['product'],
			'allowed_methods' => $context['allowed_methods'],
			'open_classes' => $context['open_classes'],
			'billing_profile' => $context['billing_profile'],
			'idempotency_key' => $this->_generate_idempotency_key(),
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Lookup Brazilian postal code (CEP) using local DB cache and ViaCEP fallback.
	 *
	 * @param string $cep Raw CEP string from URL segment
	 * @return void
	 */
	public function lookup_cep(string $cep)
	{
		$use_case = new LookupPostalCodeUseCase(
			ModelFactory::make('postal_code_model'),
			new ViaCepLookupAdapter()
		);
		$result = $use_case->execute($cep);
		$postal_code = $result['postal_code'];

		json_response([
			'found' => $result['found'],
			'source' => $result['source'],
			'postal_code' => $postal_code ? $postal_code->get_postal_code() : null,
			'street' => $postal_code ? $postal_code->get_street() : null,
			'neighborhood' => $postal_code ? $postal_code->get_neighborhood() : null,
			'city' => $postal_code ? $postal_code->get_city() : null,
			'state' => $postal_code ? $postal_code->get_state() : null,
		]);
	}

	/**
	 * Build GetCartContextUseCase with injected dependencies.
	 *
	 * @return GetCartContextUseCase
	 */
	private function _build_cart_context_use_case(): GetCartContextUseCase
	{
		return new GetCartContextUseCase(
			ModelFactory::make('cart_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('product_model'),
			ModelFactory::make('payment_configuration_model'),
			ModelFactory::make('payment_provider_model'),
			ModelFactory::make('course_class_model'),
			ModelFactory::make('payment_customer_model'),
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('user_model')
		);
	}

	/**
	 * Build CheckoutCartUseCase with all injected dependencies.
	 *
	 * @return CheckoutCartUseCase
	 */
	private function _build_cart_checkout_use_case(): CheckoutCartUseCase
	{
		$course_model = ModelFactory::make('course_model');
		$enrollment_model = ModelFactory::make('enrollment_model');

		$create_enrollment = new CreateEnrollmentWithSnapshotUseCase(
			$enrollment_model,
			ModelFactory::make('enrollment_curriculum_snapshot_model'),
			$course_model,
			ModelFactory::make('course_class_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('lesson_block_model')
		);

		$gateway_adapter = new ProvidersSdkGatewayAdapter(
			LibraryFactory::make('credential_encryption_library'),
			new Ci3PsrLogger()
		);

		return new CheckoutCartUseCase(
			ModelFactory::make('transaction_model'),
			ModelFactory::make('cart_model'),
			ModelFactory::make('order_model'),
			ModelFactory::make('order_item_model'),
			$course_model,
			ModelFactory::make('product_model'),
			ModelFactory::make('product_price_version_model'),
			ModelFactory::make('payment_configuration_model'),
			ModelFactory::make('payment_account_model'),
			ModelFactory::make('payment_credential_model'),
			ModelFactory::make('payment_provider_model'),
			ModelFactory::make('payment_customer_model'),
			ModelFactory::make('subscription_model'),
			ModelFactory::make('subscription_cycle_model'),
			ModelFactory::make('charge_model'),
			$enrollment_model,
			ModelFactory::make('user_model'),
			$gateway_adapter,
			$create_enrollment,
			new ActivateEnrollmentUseCase($enrollment_model, $course_model),
			new UpdateEnrollmentStatusUseCase($enrollment_model)
		);
	}

	/**
	 * Build CheckoutCourseUseCase with all injected dependencies.
	 *
	 * @return CheckoutCourseUseCase
	 */
	private function _build_checkout_use_case(): CheckoutCourseUseCase
	{
		$course_model = ModelFactory::make('course_model');
		$enrollment_model = ModelFactory::make('enrollment_model');

		$create_enrollment = new CreateEnrollmentWithSnapshotUseCase(
			$enrollment_model,
			ModelFactory::make('enrollment_curriculum_snapshot_model'),
			$course_model,
			ModelFactory::make('course_class_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('lesson_block_model')
		);

		$gateway_adapter = new ProvidersSdkGatewayAdapter(
			LibraryFactory::make('credential_encryption_library'),
			new Ci3PsrLogger()
		);

		return new CheckoutCourseUseCase(
			ModelFactory::make('transaction_model'),
			$course_model,
			ModelFactory::make('product_model'),
			ModelFactory::make('product_price_version_model'),
			ModelFactory::make('payment_configuration_model'),
			ModelFactory::make('payment_account_model'),
			ModelFactory::make('payment_credential_model'),
			ModelFactory::make('payment_provider_model'),
			ModelFactory::make('payment_customer_model'),
			ModelFactory::make('order_model'),
			ModelFactory::make('subscription_model'),
			ModelFactory::make('subscription_cycle_model'),
			ModelFactory::make('charge_model'),
			$enrollment_model,
			ModelFactory::make('user_model'),
			$gateway_adapter,
			$create_enrollment,
			new ActivateEnrollmentUseCase($enrollment_model, $course_model),
			new UpdateEnrollmentStatusUseCase($enrollment_model)
		);
	}

	/**
	 * Generate a UUID v4 idempotency key for checkout form rendering.
	 *
	 * @return string
	 */
	private function _generate_idempotency_key(): string
	{
		$bytes = random_bytes(16);
		$bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
		$bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);

		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
	}

	/**
	 * Resolve fallback redirect URL on domain exceptions.
	 *
	 * @return string
	 */
	protected function get_redirect_back_url(): string
	{
		$referer = $this->input->server('HTTP_REFERER');
		if ($referer) {
			return $referer;
		}

		$course_segment = $this->uri->segment(3);
		if ($course_segment !== null && ctype_digit((string) $course_segment)) {
			return site_url('aluno/checkout/' . $course_segment);
		}

		return site_url('aluno/carrinho');
	}
}
