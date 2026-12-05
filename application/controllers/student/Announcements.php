<?php

defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\exceptions\NotFoundException;
use app\factories\ModelFactory;
use app\usecases\notification\CountUnreadAnnouncementsUseCase;
use app\usecases\notification\ListUserInboxAnnouncementsUseCase;
use app\usecases\notification\ReadUserAnnouncementUseCase;

/**
 * Announcements Controller (Student Area)
 *
 * Displays the student's notification board, handles individual read tracking,
 * and exposes unread counter endpoints.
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
	 * Display student's announcement board (inbox).
	 *
	 * @return void
	 */
	public function index()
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
			'title' => 'Mural de Avisos — ' . get_institution_name(),
			'page_name' => 'student/announcements/index',
			'items' => $inbox['data'],
			'total_items' => $inbox['total'],
			'unread_count' => $unread_count,
			'unread_announcements_count' => $unread_count,
			'current_filter' => $filter,
			'current_page' => $page,
			'per_page' => $per_page,
			'page_js' => ['announcements/inbox.js'],
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Open an announcement and mark it as read exclusively for the logged-in student.
	 *
	 * @param int|string|null $announcement_id Announcement ID
	 * @return void
	 */
	public function detail($announcement_id = null)
	{
		if ($announcement_id === null || !is_numeric($announcement_id) || (int) $announcement_id <= 0) {
			throw new NotFoundException("Announcement not found");
		}

		$user_id = (int) $this->session->userdata('user_id');
		$use_case = new ReadUserAnnouncementUseCase(ModelFactory::make('announcement_model'));
		$result = $use_case->execute((int) $announcement_id, $user_id);

		$data = [
			'title' => $result['announcement']->get_title() . ' — ' . get_institution_name(),
			'page_name' => 'student/announcements/detail',
			'announcement' => $result['announcement'],
			'recipient' => $result['recipient'],
			'unread_announcements_count' => $this->get_unread_announcements_count(),
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Mark an announcement as read for the logged-in student via POST.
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
			redirect('aluno/avisos');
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
		redirect('aluno/avisos');
	}

	/**
	 * Return unread announcement count for the logged-in student as JSON.
	 *
	 * @return void
	 */
	public function unread_count()
	{
		$user_id = (int) $this->session->userdata('user_id');
		$use_case = new CountUnreadAnnouncementsUseCase(ModelFactory::make('announcement_model'));
		$count = $use_case->execute($user_id);

		json_response([
			'success' => true,
			'unread_count' => $count,
		]);
	}

	/**
	 * Fallback redirect URL when an application exception occurs in HTML requests.
	 *
	 * @return string
	 */
	protected function get_redirect_back_url(): string
	{
		$referer = $this->input->server('HTTP_REFERER');
		return $referer ?: site_url('aluno/avisos');
	}
}
