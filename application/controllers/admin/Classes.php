<?php

defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\course_class\value_objects\ClassStatus;
use app\domain\course_class\value_objects\EnrollmentLimit;
use app\domain\exceptions\NotFoundException;
use app\factories\ModelFactory;
use app\usecases\course\ListCoursesUseCase;
use app\usecases\course_class\CreateCourseClassUseCase;
use app\usecases\course_class\GetCourseClassUseCase;
use app\usecases\course_class\ListCourseClassesUseCase;
use app\usecases\course_class\ToggleClassStatusUseCase;
use app\usecases\course_class\UpdateCourseClassUseCase;

/**
 * Classes Cohort Administration Controller
 *
 * Handles management of student cohorts/classes, server-side listing,
 * creation, editing, status changes, and detail inspection.
 */
class Classes extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * List all class cohorts with filters.
	 *
	 * @return void
	 */
	public function index()
	{
		$list_courses = new ListCoursesUseCase(ModelFactory::make('course_model'));
		$courses = $list_courses->execute();

		$data = [
			'title' => 'Gerenciamento de Turmas',
			'page_name' => 'admin/classes/index',
			'courses' => $courses,
			'page_js' => ['admin/classes/index.js'],
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Server-side DataTables endpoint for classes.
	 *
	 * @return void
	 */
	public function ajax_data()
	{
		$draw = (int) $this->input->get('draw');
		$start = (int) $this->input->get('start');
		$length = (int) $this->input->get('length');
		if ($length <= 0) {
			$length = 25;
		}

		$search = $this->input->get('search');
		$search_value = is_array($search) ? ($search['value'] ?? '') : '';

		$order = $this->input->get('order');
		$order_col_index = is_array($order) && isset($order[0]['column']) ? (int) $order[0]['column'] : 0;
		$order_dir = is_array($order) && isset($order[0]['dir']) ? (string) $order[0]['dir'] : 'desc';

		$course_filter = $this->input->get('course_id');
		$course_id = (!empty($course_filter) && is_numeric($course_filter)) ? (int) $course_filter : null;

		$status_filter = $this->input->get('status');
		$status = !empty($status_filter) ? (string) $status_filter : null;

		$col_map = ['id', 'name', 'course_id', 'starts_at', 'status', 'created_at'];
		$order_col = $col_map[$order_col_index] ?? 'id';

		$class_model = ModelFactory::make('course_class_model');
		$use_case = new ListCourseClassesUseCase($class_model);
		$result = $use_case->execute(
			$start,
			$length,
			$search_value,
			$order_col,
			$order_dir,
			$course_id,
			$status
		);

		$data = [];
		foreach ($result['data'] as $course_class) {
			$status_slug = (string) $course_class->get_status();
			$status_badge = match ($status_slug) {
				ClassStatus::OPEN_ENROLLMENT => '<span class="edu-badge edu-badge-success edu-badge-dot">Inscrições Abertas</span>',
				ClassStatus::IN_PROGRESS => '<span class="edu-badge edu-badge-primary edu-badge-dot">Em Andamento</span>',
				ClassStatus::COMPLETED => '<span class="edu-badge edu-badge-neutral">Concluída</span>',
				ClassStatus::CANCELLED => '<span class="edu-badge edu-badge-danger">Cancelada</span>',
				default => '<span class="edu-badge edu-badge-warning">Rascunho</span>',
			};

			$limit = $course_class->get_enrollment_limit();
			$capacity_text = $limit->is_limited()
				? (int) $limit->get_max_students() . ' vagas'
				: 'Ilimitadas';

			$starts_at = $course_class->get_starts_at();
			$ends_at = $course_class->get_ends_at();
			$period_text = '—';
			if ($starts_at !== null && $ends_at !== null) {
				$period_text = $starts_at->format('d/m/Y') . ' — ' . $ends_at->format('d/m/Y');
			} elseif ($starts_at !== null) {
				$period_text = 'Início: ' . $starts_at->format('d/m/Y');
			}

			$actions = '
				<div class="edu-action-group justify-content-center">
					<a href="' . base_url('admin/turmas/' . $course_class->get_id()) . '" class="edu-action-btn" title="Visualizar Turma" aria-label="Visualizar turma">
						<i class="bi bi-eye" aria-hidden="true"></i>
					</a>
					<a href="' . base_url('admin/turmas/' . $course_class->get_id() . '/editar') . '" class="edu-action-btn edu-action-btn-edit" title="Editar Turma" aria-label="Editar turma">
						<i class="bi bi-pencil" aria-hidden="true"></i>
					</a>
				</div>
			';

			$data[] = [
				'id' => $course_class->get_id(),
				'name' => '<a href="' . base_url('admin/turmas/' . $course_class->get_id()) . '" class="fw-semibold text-decoration-none" style="color: var(--edu-text-heading);">' . html_escape($course_class->get_name()) . '</a>',
				'course' => html_escape($course_class->get_course_title() ?? 'Curso #' . $course_class->get_course_id()),
				'period' => html_escape($period_text),
				'capacity' => html_escape($capacity_text),
				'status' => $status_badge,
				'actions' => $actions,
			];
		}

		json_response([
			'draw' => $draw,
			'recordsTotal' => $class_model->count_all(),
			'recordsFiltered' => $result['recordsFiltered'],
			'data' => $data,
		]);
	}

	/**
	 * Display detail view for a specific class cohort.
	 *
	 * @param int|null $class_id Class identifier
	 * @return void
	 */
	public function detail($class_id = null)
	{
		if ($class_id === null || (int) $class_id <= 0) {
			throw new NotFoundException("Course class not found");
		}

		$use_case = new GetCourseClassUseCase(ModelFactory::make('course_class_model'));
		$course_class = $use_case->execute((int) $class_id);

		$data = [
			'title' => $course_class->get_name(),
			'page_name' => 'admin/classes/detail',
			'course_class' => $course_class,
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Display creation form or process class creation.
	 *
	 * @return void
	 */
	public function create()
	{
		if ($this->input->method() === 'post') {
			$this->_set_form_validation_rules();

			if ($this->form_validation->run() === TRUE) {
				$use_case = new CreateCourseClassUseCase(
					ModelFactory::make('course_class_model'),
					ModelFactory::make('course_model')
				);

				$limit_type = (string) ($this->input->post('enrollment_limit_type') ?: EnrollmentLimit::TYPE_UNLIMITED);
				$max_students_raw = $this->input->post('max_students');
				$max_students = ($limit_type === EnrollmentLimit::TYPE_LIMITED && $max_students_raw !== '' && $max_students_raw !== null)
					? (int) $max_students_raw
					: null;

				$created_class = $use_case->execute(
					(int) $this->input->post('course_id'),
					(string) $this->input->post('name'),
					$this->input->post('description') !== '' ? (string) $this->input->post('description') : null,
					(string) ($this->input->post('status') ?: ClassStatus::DRAFT),
					$limit_type,
					$max_students,
					$this->_parse_datetime($this->input->post('enrollment_starts_at')),
					$this->_parse_datetime($this->input->post('enrollment_ends_at')),
					$this->_parse_datetime($this->input->post('starts_at')),
					$this->_parse_datetime($this->input->post('ends_at'))
				);

				$this->session->set_flashdata('success', 'Turma criada com sucesso!');
				redirect('admin/turmas/' . $created_class->get_id() . '/editar');
			}
		}

		$list_courses = new ListCoursesUseCase(ModelFactory::make('course_model'));
		$courses = $list_courses->execute();

		$data = [
			'title' => 'Nova Turma',
			'page_name' => 'admin/classes/form',
			'course_class' => null,
			'courses' => $courses,
			'page_js' => ['admin/classes/form.js'],
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Display edit form or process class update.
	 *
	 * @param int|null $class_id Class identifier
	 * @return void
	 */
	public function edit($class_id = null)
	{
		if ($class_id === null || (int) $class_id <= 0) {
			throw new NotFoundException("Course class not found");
		}

		$class_id = (int) $class_id;
		$class_model = ModelFactory::make('course_class_model');
		$course_model = ModelFactory::make('course_model');

		if ($this->input->method() === 'post') {
			$this->_set_form_validation_rules();

			if ($this->form_validation->run() === TRUE) {
				$update_use_case = new UpdateCourseClassUseCase($class_model, $course_model);

				$limit_type = (string) ($this->input->post('enrollment_limit_type') ?: EnrollmentLimit::TYPE_UNLIMITED);
				$max_students_raw = $this->input->post('max_students');
				$max_students = ($limit_type === EnrollmentLimit::TYPE_LIMITED && $max_students_raw !== '' && $max_students_raw !== null)
					? (int) $max_students_raw
					: null;

				$update_use_case->execute(
					$class_id,
					(int) $this->input->post('course_id'),
					(string) $this->input->post('name'),
					$this->input->post('description') !== '' ? (string) $this->input->post('description') : null,
					(string) ($this->input->post('status') ?: ClassStatus::DRAFT),
					$limit_type,
					$max_students,
					$this->_parse_datetime($this->input->post('enrollment_starts_at')),
					$this->_parse_datetime($this->input->post('enrollment_ends_at')),
					$this->_parse_datetime($this->input->post('starts_at')),
					$this->_parse_datetime($this->input->post('ends_at'))
				);

				$this->session->set_flashdata('success', 'Turma atualizada com sucesso!');
				redirect('admin/turmas/' . $class_id . '/editar');
			}
		}

		$get_use_case = new GetCourseClassUseCase($class_model);
		$course_class = $get_use_case->execute($class_id);

		$list_courses = new ListCoursesUseCase($course_model);
		$courses = $list_courses->execute();

		$data = [
			'title' => 'Editar Turma',
			'page_name' => 'admin/classes/form',
			'course_class' => $course_class,
			'courses' => $courses,
			'page_js' => ['admin/classes/form.js'],
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Update operational status of a class cohort via POST.
	 *
	 * @param int|null $class_id Class identifier
	 * @return void
	 */
	public function toggle_status($class_id = null)
	{
		if ($class_id === null || (int) $class_id <= 0) {
			throw new NotFoundException("Course class not found");
		}

		$this->form_validation->set_rules('status', 'Status', 'required|trim');

		if ($this->input->method() === 'post' && $this->form_validation->run() === TRUE) {
			$use_case = new ToggleClassStatusUseCase(ModelFactory::make('course_class_model'));
			$use_case->execute((int) $class_id, (string) $this->input->post('status'));
			$this->session->set_flashdata('success', 'Status da turma atualizado com sucesso!');
		}

		redirect('admin/turmas/' . (int) $class_id);
	}

	/**
	 * Register validation rules for class create/edit forms.
	 *
	 * @return void
	 */
	private function _set_form_validation_rules(): void
	{
		$this->form_validation->set_rules('course_id', 'Curso', 'required|integer|greater_than[0]');
		$this->form_validation->set_rules('name', 'Nome da Turma', 'required|trim|max_length[255]');
		$this->form_validation->set_rules('status', 'Status', 'required|trim');
		$this->form_validation->set_rules('enrollment_limit_type', 'Limite de Vagas', 'required|trim');
	}

	/**
	 * Parse an optional datetime input string into a DateTime instance.
	 *
	 * @param mixed $raw_value
	 * @return DateTime|null
	 */
	private function _parse_datetime(mixed $raw_value): ?DateTime
	{
		if (!is_string($raw_value)) {
			return null;
		}

		$trimmed = trim($raw_value);
		if ($trimmed === '') {
			return null;
		}

		return new DateTime($trimmed);
	}
}
