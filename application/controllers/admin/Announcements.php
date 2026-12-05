<?php

defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\exceptions\NotFoundException;
use app\domain\notification\Announcement;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\factories\ModelFactory;
use app\infrastructure\queue\MysqlQueueAdapter;
use app\usecases\notification\CountUnreadAnnouncementsUseCase;
use app\usecases\notification\DeleteAnnouncementUseCase;
use app\usecases\notification\GetAnnouncementDetailUseCase;
use app\usecases\notification\ListAnnouncementTargetOptionsUseCase;
use app\usecases\notification\ListSentAnnouncementsUseCase;
use app\usecases\notification\ListUserInboxAnnouncementsUseCase;
use app\usecases\notification\ReadUserAnnouncementUseCase;
use app\usecases\notification\SendAnnouncementUseCase;

/**
 * Announcements Controller (Admin & Manager Inbox)
 *
 * Manages publishing multi-target announcements, viewing read-tracking audits,
 * soft-deleting announcements, and reading received announcements in admin inbox.
 */
class Announcements extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Display sent announcements board (admin history).
	 *
	 * @return void
	 */
	public function index()
	{
		$data = [
			'title' => 'Mural de Avisos',
			'page_name' => 'admin/announcements/index',
			'page_js' => ['admin/announcements/index.js'],
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Server-side DataTables endpoint for sent announcements.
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
		$search_value = is_array($search) ? (string) ($search['value'] ?? '') : '';

		$order = $this->input->get('order');
		$order_col_index = is_array($order) && isset($order[0]['column']) ? (int) $order[0]['column'] : 0;
		$order_dir = is_array($order) && isset($order[0]['dir']) ? (string) $order[0]['dir'] : 'desc';

		$target_type_filter = $this->input->get('target_type');
		$target_type = (!empty($target_type_filter)) ? (string) $target_type_filter : null;

		$col_map = [
			0 => 'id',
			1 => 'title',
			2 => 'priority',
			3 => 'target_type',
			5 => 'created_at',
		];
		$order_col = $col_map[$order_col_index] ?? 'created_at';

		$use_case = new ListSentAnnouncementsUseCase(ModelFactory::make('announcement_model'));
		$result = $use_case->execute(
			$start,
			$length,
			$search_value,
			$order_col,
			$order_dir,
			$target_type
		);

		$rows = [];
		foreach ($result['data'] as $item) {
			$announcement = $item['announcement'];
			$total_recipients = (int) $item['total_recipients'];
			$read_count = (int) $item['read_count'];
			$announcement_id = (int) $announcement->get_id();

			$priority_badge = $this->format_priority_badge((string) $announcement->get_priority());
			$target_label = $this->format_target_label($announcement);

			$detail_url = base_url('admin/avisos/' . $announcement_id);
			$delete_url = base_url('admin/avisos/excluir/' . $announcement_id);

			$actions = '<div class="edu-action-group justify-content-center">'
				. '<a href="' . $detail_url . '" class="edu-action-btn" title="Detalhes e Leituras" aria-label="Visualizar detalhes">'
				. '<i class="bi bi-eye" aria-hidden="true"></i></a>'
				. '<button type="button" class="edu-action-btn edu-action-btn-delete btn-delete-announcement" '
				. 'data-delete-url="' . html_escape($delete_url) . '" '
				. 'data-title="' . html_escape($announcement->get_title()) . '" '
				. 'title="Excluir Aviso" aria-label="Excluir aviso">'
				. '<i class="bi bi-trash3" aria-hidden="true"></i></button>'
				. '</div>';

			$rows[] = [
				'id' => $announcement_id,
				'title' => '<a href="' . $detail_url . '" class="fw-semibold text-decoration-none" style="color: var(--edu-text-heading);">' . html_escape($announcement->get_title()) . '</a>',
				'priority' => $priority_badge,
				'target' => $target_label,
				'read_progress' => '<span class="edu-badge edu-badge-neutral">' . $read_count . ' / ' . $total_recipients . ' lidos</span>',
				'created_at' => $announcement->get_created_at() ? $announcement->get_created_at()->format('d/m/Y H:i') : '—',
				'actions' => $actions,
			];
		}

		json_response([
			'draw' => $draw,
			'recordsTotal' => $result['recordsTotal'],
			'recordsFiltered' => $result['recordsFiltered'],
			'data' => $rows,
		]);
	}

	/**
	 * Display announcement creation form and handle multi-target submission.
	 *
	 * @return void
	 */
	public function create()
	{
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('title', 'Título do Aviso', 'required|trim|max_length[200]');
			$this->form_validation->set_rules('body', 'Mensagem do Aviso', 'required|trim');
			$this->form_validation->set_rules('priority', 'Prioridade', 'required|trim|in_list[normal,important,urgent]');
			$this->form_validation->set_rules(
				'target_type',
				'Público-Alvo',
				'required|trim|in_list[all_students,single_student,selected_class_students,all_class_students,admin_role]'
			);

			if ($this->form_validation->run() === TRUE) {
				$sender_id = (int) $this->session->userdata('user_id');

				$course_raw = $this->input->post('target_course_id');
				$class_raw = $this->input->post('target_class_id');
				$role_raw = $this->input->post('target_role_id');
				$single_student_raw = $this->input->post('recipient_user_id');
				$selected_students_raw = $this->input->post('recipient_user_ids');

				$use_case = new SendAnnouncementUseCase(
					ModelFactory::make('announcement_model'),
					ModelFactory::make('user_model'),
					ModelFactory::make('role_model'),
					ModelFactory::make('enrollment_model'),
					ModelFactory::make('course_model'),
					ModelFactory::make('course_class_model'),
					ModelFactory::make('transaction_model'),
					new MysqlQueueAdapter(ModelFactory::make('job_model'))
				);

				$use_case->execute(
					$sender_id,
					(string) $this->input->post('title'),
					(string) $this->input->post('body'),
					(string) $this->input->post('priority'),
					(string) $this->input->post('target_type'),
					is_numeric($course_raw) && (int) $course_raw > 0 ? (int) $course_raw : null,
					is_numeric($class_raw) && (int) $class_raw > 0 ? (int) $class_raw : null,
					is_numeric($role_raw) && (int) $role_raw > 0 ? (int) $role_raw : null,
					is_numeric($single_student_raw) && (int) $single_student_raw > 0 ? (int) $single_student_raw : null,
					is_array($selected_students_raw) ? $selected_students_raw : []
				);

				$this->session->set_flashdata('success', 'Aviso enviado com sucesso!');
				redirect('admin/avisos');
			}
		}

		$options_use_case = new ListAnnouncementTargetOptionsUseCase(
			ModelFactory::make('course_model'),
			ModelFactory::make('course_class_model'),
			ModelFactory::make('role_model'),
			ModelFactory::make('user_model'),
			ModelFactory::make('enrollment_model')
		);
		$options = $options_use_case->execute();

		$data = [
			'title' => 'Novo Aviso',
			'page_name' => 'admin/announcements/create',
			'courses' => $options['courses'],
			'classes' => $options['classes'],
			'admin_roles' => $options['admin_roles'],
			'students' => $options['students'],
			'page_js' => ['admin/announcements/create.js'],
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * AJAX endpoint returning eligible student candidates by search term, course, or class.
	 *
	 * @return void
	 */
	public function ajax_students()
	{
		$course_raw = $this->input->get('course_id');
		$class_raw = $this->input->get('class_id');
		$search = (string) ($this->input->get('search') ?? '');

		$options_use_case = new ListAnnouncementTargetOptionsUseCase(
			ModelFactory::make('course_model'),
			ModelFactory::make('course_class_model'),
			ModelFactory::make('role_model'),
			ModelFactory::make('user_model'),
			ModelFactory::make('enrollment_model')
		);

		$result = $options_use_case->execute(
			'students',
			is_numeric($course_raw) && (int) $course_raw > 0 ? (int) $course_raw : null,
			is_numeric($class_raw) && (int) $class_raw > 0 ? (int) $class_raw : null,
			$search,
			50
		);

		$students = [];
		foreach ($result['students'] as $student) {
			$students[] = [
				'id' => (int) $student->get_id(),
				'name' => $student->get_name(),
				'email' => (string) $student->get_email(),
			];
		}

		json_response([
			'success' => true,
			'data' => $students,
		]);
	}

	/**
	 * Display sent announcement details and per-recipient read tracking table.
	 *
	 * @param int|string|null $announcement_id Announcement ID
	 * @return void
	 */
	public function detail($announcement_id = null)
	{
		if ($announcement_id === null || !is_numeric($announcement_id) || (int) $announcement_id <= 0) {
			throw new NotFoundException("Announcement not found");
		}

		$use_case = new GetAnnouncementDetailUseCase(ModelFactory::make('announcement_model'));
		$detail = $use_case->execute((int) $announcement_id);

		$data = [
			'title' => $detail['announcement']->get_title(),
			'page_name' => 'admin/announcements/detail',
			'announcement' => $detail['announcement'],
			'recipients' => $detail['recipients'],
			'total_recipients' => $detail['total_recipients'],
			'read_count' => $detail['read_count'],
			'page_js' => ['admin/announcements/detail.js'],
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Soft delete a sent announcement.
	 *
	 * @param int|string|null $announcement_id Announcement ID
	 * @return void
	 */
	public function delete($announcement_id = null)
	{
		if ($announcement_id === null || !is_numeric($announcement_id) || (int) $announcement_id <= 0) {
			throw new NotFoundException("Announcement not found");
		}

		$use_case = new DeleteAnnouncementUseCase(ModelFactory::make('announcement_model'));
		$use_case->execute((int) $announcement_id);

		if ($this->wants_json()) {
			json_response([
				'success' => true,
				'message' => 'Aviso excluído com sucesso!',
			]);
			return;
		}

		$this->session->set_flashdata('success', 'Aviso excluído com sucesso!');
		redirect('admin/avisos');
	}

	/**
	 * Display received announcements inbox for authenticated administrative/manager users.
	 *
	 * @return void
	 */
	public function inbox()
	{
		$user_id = (int) $this->session->userdata('user_id');
		$filter = (string) ($this->input->get('filtro') ?? '');
		$only_unread = $filter === 'nao-lidas' ? true : ($filter === 'lidas' ? false : null);
		$page = max(1, (int) ($this->input->get('pagina') ?? 1));
		$per_page = 12;
		$offset = ($page - 1) * $per_page;

		$announcement_model = ModelFactory::make('announcement_model');
		$inbox_use_case = new ListUserInboxAnnouncementsUseCase($announcement_model);
		$count_use_case = new CountUnreadAnnouncementsUseCase($announcement_model);

		$inbox = $inbox_use_case->execute($user_id, $offset, $per_page, $only_unread);
		$unread_count = $count_use_case->execute($user_id);

		$data = [
			'title' => 'Avisos Recebidos',
			'page_name' => 'admin/announcements/inbox',
			'items' => $inbox['data'],
			'total_items' => $inbox['total'],
			'unread_count' => $unread_count,
			'unread_announcements_count' => $unread_count,
			'current_filter' => $filter,
			'current_page' => $page,
			'per_page' => $per_page,
			'page_js' => ['announcements/inbox.js'],
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Open an individual announcement in the admin inbox and mark it as read for the current user.
	 *
	 * @param int|string|null $announcement_id Announcement ID
	 * @return void
	 */
	public function read_inbox($announcement_id = null)
	{
		if ($announcement_id === null || !is_numeric($announcement_id) || (int) $announcement_id <= 0) {
			throw new NotFoundException("Announcement not found");
		}

		$user_id = (int) $this->session->userdata('user_id');
		$use_case = new ReadUserAnnouncementUseCase(ModelFactory::make('announcement_model'));
		$result = $use_case->execute((int) $announcement_id, $user_id);

		$data = [
			'title' => $result['announcement']->get_title(),
			'page_name' => 'admin/announcements/inbox_detail',
			'announcement' => $result['announcement'],
			'recipient' => $result['recipient'],
			'unread_announcements_count' => $this->get_unread_announcements_count(),
		];

		$this->load->view('layout/admin', $data);
	}

	/**
	 * Mark an announcement as read for the currently authenticated admin/manager user via POST.
	 *
	 * @param int|string|null $announcement_id Announcement ID
	 * @return void
	 */
	public function mark_as_read($announcement_id = null)
	{
		if ($this->input->method() !== 'post') {
			if ($this->wants_json()) {
				json_response(['error' => true, 'message' => 'Método não permitido.'], 405);
				return;
			}
			redirect('admin/avisos/recebidos');
		}

		if ($announcement_id === null || !is_numeric($announcement_id) || (int) $announcement_id <= 0) {
			throw new NotFoundException("Announcement not found");
		}

		$user_id = (int) $this->session->userdata('user_id');
		$announcement_model = ModelFactory::make('announcement_model');
		$read_use_case = new ReadUserAnnouncementUseCase($announcement_model);
		$count_use_case = new CountUnreadAnnouncementsUseCase($announcement_model);

		$result = $read_use_case->execute((int) $announcement_id, $user_id);
		$unread_count = $count_use_case->execute($user_id);

		if ($this->wants_json()) {
			$read_at = $result['recipient']->get_read_at();
			json_response([
				'success' => true,
				'message' => 'Aviso marcado como visto.',
				'data' => [
					'announcement_id' => (int) $announcement_id,
					'read_at' => $read_at?->format('Y-m-d H:i:s'),
					'read_at_formatted' => $read_at?->format('d/m/Y H:i'),
					'unread_count' => $unread_count,
				],
			]);
			return;
		}

		$this->session->set_flashdata('success', 'Aviso marcado como visto.');
		redirect('admin/avisos/recebidos');
	}

	/**
	 * Fallback redirect URL when an application exception occurs in HTML requests.
	 *
	 * @return string
	 */
	protected function get_redirect_back_url(): string
	{
		$referer = $this->input->server('HTTP_REFERER');
		return $referer ?: site_url('admin/avisos');
	}

	/**
	 * Format HTML badge for announcement priority.
	 *
	 * @param string $priority Priority slug
	 * @return string
	 */
	private function format_priority_badge(string $priority): string
	{
		return match ($priority) {
			AnnouncementPriority::URGENT => '<span class="edu-badge edu-badge-danger edu-badge-dot">Urgente</span>',
			AnnouncementPriority::IMPORTANT => '<span class="edu-badge edu-badge-warning edu-badge-dot">Importante</span>',
			default => '<span class="edu-badge edu-badge-neutral edu-badge-dot">Normal</span>',
		};
	}

	/**
	 * Format readable target audience summary for table display.
	 *
	 * @param Announcement $announcement Announcement entity
	 * @return string
	 */
	private function format_target_label(Announcement $announcement): string
	{
		$target_type = (string) $announcement->get_target_type();

		return match ($target_type) {
			TargetType::ALL_STUDENTS => '<span class="edu-badge edu-badge-primary">Todos os Alunos</span>',
			TargetType::SINGLE_STUDENT => '<span class="edu-badge edu-badge-accent">Aluno Específico</span>',
			TargetType::SELECTED_CLASS_STUDENTS => '<span class="edu-badge edu-badge-primary">Alunos Selecionados</span>'
				. ($announcement->get_target_class_name() ? ' <small class="text-edu-muted">' . html_escape($announcement->get_target_class_name()) . '</small>' : ($announcement->get_target_course_title() ? ' <small class="text-edu-muted">' . html_escape($announcement->get_target_course_title()) . '</small>' : '')),
			TargetType::ALL_CLASS_STUDENTS => '<span class="edu-badge edu-badge-success">Turma / Curso</span>'
				. ($announcement->get_target_class_name() ? ' <small class="text-edu-muted">' . html_escape($announcement->get_target_class_name()) . '</small>' : ($announcement->get_target_course_title() ? ' <small class="text-edu-muted">' . html_escape($announcement->get_target_course_title()) . '</small>' : '')),
			TargetType::ADMIN_ROLE => '<span class="edu-badge edu-badge-warning">Perfil: ' . html_escape($announcement->get_target_role_name() ?? 'Administrativo') . '</span>',
			default => '<span class="edu-badge edu-badge-neutral">' . html_escape($target_type) . '</span>',
		};
	}
}
