<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\exceptions\ValidationException;
use app\factories\ModelFactory;
use app\usecases\sales\AddToCartUseCase;
use app\usecases\sales\ClearCartUseCase;
use app\usecases\sales\GetCartContextUseCase;
use app\usecases\sales\RemoveFromCartUseCase;
use app\usecases\sales\UpdateCartItemClassUseCase;

/**
 * Shopping Cart Controller (Student Area)
 *
 * Handles viewing, adding courses, updating selected classes, removing items,
 * and clearing the student's persistent shopping cart.
 */
class Cart extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Display the shopping cart summary page or return JSON context for AJAX requests.
	 *
	 * @return void
	 */
	public function index()
	{
		$user_id = (int) $this->session->userdata('user_id');
		$context = $this->_build_cart_context_use_case()->execute($user_id, false);

		if (!empty($context['payment_incompatibility_message'])) {
			$context['payment_incompatibility_message'] = $this->translate_exception_message(
				(string) $context['payment_incompatibility_message']
			);
		}
		foreach ($context['items'] as $index => $item_entry) {
			if (!empty($item_entry['error'])) {
				$context['items'][$index]['error'] = $this->translate_exception_message((string) $item_entry['error']);
			}
		}

		if ($this->wants_json()) {
			$serialized_items = [];
			foreach ($context['items'] as $item_entry) {
				$course = $item_entry['course'];
				$selected_class = $item_entry['selected_class'];
				$serialized_items[] = [
					'course_id' => $item_entry['cart_item']->get_course_id(),
					'course_title' => $course ? $course->get_title() : null,
					'class_id' => $item_entry['cart_item']->get_class_id(),
					'class_name' => $selected_class ? $selected_class->get_name() : null,
					'amount_in_cents' => $item_entry['amount_in_cents'],
					'is_available' => $item_entry['is_available'],
					'error' => $item_entry['error'] ?? null,
				];
			}

			json_response([
				'total_items' => $context['total_items'],
				'subtotal_in_cents' => $context['subtotal_in_cents'],
				'currency' => $context['currency'],
				'allowed_methods' => $context['allowed_methods'],
				'max_installments' => $context['max_installments'],
				'has_paid_items' => $context['has_paid_items'],
				'has_subscription_items' => $context['has_subscription_items'],
				'payment_compatible' => $context['payment_compatible'],
				'items' => $serialized_items,
			]);
			return;
		}

		$data = [
			'title' => 'Meu Carrinho — ' . get_institution_name(),
			'page_name' => 'student/cart',
			'page_js' => 'student/cart.js',
			'cart_context' => $context,
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Add a course (and optional class) to the student's active cart.
	 *
	 * @return void
	 * @throws ValidationException When input validation fails
	 */
	public function add()
	{
		if ($this->input->method() !== 'post') {
			redirect('aluno/carrinho');
		}

		$inputs = (array) $this->get_input();
		$this->form_validation->set_data($inputs);
		$this->form_validation->set_rules('course_id', 'Curso', 'required|is_natural_no_zero');

		$raw_class_id = $this->get_input('class_id');
		if ($raw_class_id !== null && $raw_class_id !== '') {
			$this->form_validation->set_rules('class_id', 'Turma', 'is_natural_no_zero');
		}

		if ($this->form_validation->run() !== TRUE) {
			throw new ValidationException('Validation failed', $this->form_validation->error_array());
		}

		$user_id = (int) $this->session->userdata('user_id');
		$course_id = (int) $this->get_input('course_id');
		$class_id = ($raw_class_id !== null && (int) $raw_class_id > 0) ? (int) $raw_class_id : null;

		$use_case = new AddToCartUseCase(
			ModelFactory::make('cart_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('product_model'),
			ModelFactory::make('course_class_model'),
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('user_model')
		);
		$cart = $use_case->execute($user_id, $course_id, $class_id);

		if ($this->wants_json()) {
			json_response([
				'success' => true,
				'message' => 'Curso adicionado ao carrinho.',
				'cart_id' => $cart->get_id(),
				'cart_count' => $cart->count_items(),
			]);
			return;
		}

		$this->session->set_flashdata('success', 'Curso adicionado ao carrinho.');
		redirect('aluno/carrinho');
	}

	/**
	 * Update the selected class for an item in the active cart.
	 *
	 * @return void
	 * @throws ValidationException When input validation fails
	 */
	public function update_class()
	{
		if ($this->input->method() !== 'post') {
			redirect('aluno/carrinho');
		}

		$inputs = (array) $this->get_input();
		$this->form_validation->set_data($inputs);
		$this->form_validation->set_rules('course_id', 'Curso', 'required|is_natural_no_zero');
		$this->form_validation->set_rules('class_id', 'Turma', 'required|is_natural_no_zero');

		if ($this->form_validation->run() !== TRUE) {
			throw new ValidationException('Validation failed', $this->form_validation->error_array());
		}

		$user_id = (int) $this->session->userdata('user_id');
		$course_id = (int) $this->get_input('course_id');
		$class_id = (int) $this->get_input('class_id');

		$use_case = new UpdateCartItemClassUseCase(
			ModelFactory::make('cart_model'),
			ModelFactory::make('course_class_model'),
			ModelFactory::make('enrollment_model')
		);
		$cart = $use_case->execute($user_id, $course_id, $class_id);

		if ($this->wants_json()) {
			json_response([
				'success' => true,
				'message' => 'Turma atualizada no carrinho.',
				'cart_count' => $cart->count_items(),
				'course_id' => $course_id,
				'class_id' => $class_id,
			]);
			return;
		}

		$this->session->set_flashdata('success', 'Turma atualizada no carrinho.');
		redirect('aluno/carrinho');
	}

	/**
	 * Remove a specific course from the student's active cart.
	 *
	 * @param int $course_id Course ID
	 * @return void
	 */
	public function remove(int $course_id)
	{
		if ($this->input->method() !== 'post') {
			redirect('aluno/carrinho');
		}

		$user_id = (int) $this->session->userdata('user_id');
		$use_case = new RemoveFromCartUseCase(ModelFactory::make('cart_model'));
		$cart = $use_case->execute($user_id, $course_id);

		if ($this->wants_json()) {
			json_response([
				'success' => true,
				'message' => 'Curso removido do carrinho.',
				'cart_count' => $cart->count_items(),
			]);
			return;
		}

		$this->session->set_flashdata('success', 'Curso removido do carrinho.');
		redirect('aluno/carrinho');
	}

	/**
	 * Clear all items from the student's active cart.
	 *
	 * @return void
	 */
	public function clear()
	{
		if ($this->input->method() !== 'post') {
			redirect('aluno/carrinho');
		}

		$user_id = (int) $this->session->userdata('user_id');
		$use_case = new ClearCartUseCase(ModelFactory::make('cart_model'));
		$use_case->execute($user_id);

		if ($this->wants_json()) {
			json_response([
				'success' => true,
				'message' => 'Carrinho esvaziado com sucesso.',
				'cart_count' => 0,
			]);
			return;
		}

		$this->session->set_flashdata('success', 'Carrinho esvaziado com sucesso.');
		redirect('aluno/carrinho');
	}

	/**
	 * Build GetCartContextUseCase with injected repository models.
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
	 * Resolve fallback redirect URL on domain exceptions.
	 *
	 * @return string
	 */
	protected function get_redirect_back_url(): string
	{
		$referer = $this->input->server('HTTP_REFERER');
		return $referer ?: site_url('aluno/carrinho');
	}
}
