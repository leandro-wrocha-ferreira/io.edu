<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\factories\ModelFactory;
use app\usecases\certificate\ListStudentCertificatesUseCase;
use app\usecases\enrollment\GetEnrollmentMandatoryCurriculumUseCase;
use app\usecases\enrollment\GetStudentClassroomDataUseCase;
use app\usecases\enrollment\ListStudentDashboardDataUseCase;
use app\usecases\enrollment\SaveStudentLessonNoteUseCase;
use app\usecases\enrollment\ToggleLessonCompletionUseCase;
use app\usecases\enrollment\UpdateLessonPlaybackProgressUseCase;

/**
 * Dashboard Controller (Student Area)
 *
 * Manages the student authenticated views: dashboard, learning journeys,
 * mandatory curriculum snapshot endpoint, and virtual classroom.
 */
class Dashboard extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Student panel home page.
	 *
	 * @return void
	 */
	public function index()
	{
		$user_id = (int) $this->session->userdata('user_id');

		$use_case = new ListStudentDashboardDataUseCase(
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('enrollment_curriculum_snapshot_model'),
			ModelFactory::make('course_model')
		);
		$dashboard = $use_case->execute($user_id);

		$certificates_use_case = new ListStudentCertificatesUseCase(
			ModelFactory::make('certificate_model'),
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('enrollment_lesson_progress_model')
		);
		$certificates_data = $certificates_use_case->execute($user_id);

		$data = [
			'user_name' => $this->session->userdata('user_name') ?? 'Estudante',
			'title' => 'Meu Painel — ' . get_institution_name(),
			'page_name' => 'student/dashboard',
			'active_enrollments' => $dashboard['active_enrollments'],
			'pending_enrollments' => $dashboard['pending_enrollments'],
			'metrics' => $dashboard['metrics'],
			'certificates_by_course' => $certificates_data['certificates_by_course'],
			'eligible_course_ids' => $certificates_data['eligible_course_ids'],
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Student journeys / career tracks view.
	 *
	 * @return void
	 */
	public function journeys()
	{
		$data = [
			'user_name' => $this->session->userdata('user_name') ?? 'Estudante',
			'title' => 'Trilhas & Jornadas — ' . get_institution_name(),
			'page_name' => 'student/journeys',
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * Virtual classroom view backed by real database curriculum, progress, and notes.
	 *
	 * @param int|string|null $course_id Identifier of the course
	 * @param int|string|null $lesson_id Optional specific lesson identifier
	 * @return void
	 */
	public function classroom($course_id = null, $lesson_id = null)
	{
		$user_id = (int) $this->session->userdata('user_id');
		$requested_lesson_id = $lesson_id !== null && is_numeric($lesson_id) ? (int) $lesson_id : null;

		$use_case = new GetStudentClassroomDataUseCase(
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('lesson_block_model'),
			ModelFactory::make('enrollment_lesson_progress_model'),
			ModelFactory::make('enrollment_lesson_note_model')
		);
		$classroom = $use_case->execute($user_id, (int) $course_id, $requested_lesson_id);

		$data = [
			'user_name' => $this->session->userdata('user_name') ?? 'Estudante',
			'title' => $classroom['course']->get_title() . ' — Sala de Aula Virtual — ' . get_institution_name(),
			'page_name' => 'student/classroom',
			'vendor_css' => ['video-js.css'],
			'vendor_js' => ['video.min.js', 'videojs-youtube.min.js'],
			'page_js' => ['student/classroom.js'],
			'course_id' => (int) $course_id,
			'course' => $classroom['course'],
			'enrollment' => $classroom['enrollment'],
			'modules' => $classroom['modules'],
			'active_module' => $classroom['active_module'],
			'active_module_number' => $classroom['active_module_number'],
			'active_lesson' => $classroom['active_lesson'],
			'active_lesson_number' => $classroom['active_lesson_number'],
			'previous_lesson' => $classroom['previous_lesson'],
			'next_lesson' => $classroom['next_lesson'],
			'active_lesson_progress' => $classroom['active_lesson_progress'],
			'active_lesson_note' => $classroom['active_lesson_note'],
			'video_blocks' => $classroom['video_blocks'],
			'text_blocks' => $classroom['text_blocks'],
			'attachment_blocks' => $classroom['attachment_blocks'],
			'quiz_blocks' => $classroom['quiz_blocks'],
			'completed_lesson_ids' => $classroom['completed_lesson_ids'],
			'module_stats' => $classroom['module_stats'],
			'progress' => $classroom['progress'],
		];

		$this->load->view('layout/student', $data);
	}

	/**
	 * AJAX endpoint to toggle or set a lesson's completion status for the logged-in student.
	 *
	 * @param int|string $course_id Course ID
	 * @param int|string $lesson_id Lesson ID
	 * @return void
	 */
	public function toggle_lesson_completion($course_id, $lesson_id)
	{
		if ($this->input->method() !== 'post') {
			json_response(['success' => false, 'message' => 'Método não permitido.'], 405);
			return;
		}

		$user_id = (int) $this->session->userdata('user_id');
		$completed_input = $this->get_input('completed');
		$explicit_completed = $completed_input !== null
			? filter_var($completed_input, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
			: null;

		$use_case = new ToggleLessonCompletionUseCase(
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('enrollment_lesson_progress_model')
		);
		$result = $use_case->execute($user_id, (int) $course_id, (int) $lesson_id, $explicit_completed);

		json_response([
			'success' => true,
			'message' => $result['is_completed'] ? 'Aula marcada como concluída!' : 'Conclusão da aula removida.',
			'data' => $result,
		]);
	}

	/**
	 * AJAX endpoint to save the logged-in student's personal note for a lesson.
	 *
	 * @param int|string $course_id Course ID
	 * @param int|string $lesson_id Lesson ID
	 * @return void
	 */
	public function save_lesson_note($course_id, $lesson_id)
	{
		if ($this->input->method() !== 'post') {
			json_response(['success' => false, 'message' => 'Método não permitido.'], 405);
			return;
		}

		$user_id = (int) $this->session->userdata('user_id');
		$content = (string) ($this->get_input('content') ?? '');

		$use_case = new SaveStudentLessonNoteUseCase(
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('enrollment_lesson_note_model')
		);
		$note = $use_case->execute($user_id, (int) $course_id, (int) $lesson_id, $content);

		json_response([
			'success' => true,
			'message' => 'Anotações salvas com sucesso!',
			'data' => [
				'lesson_id' => $note->get_lesson_id(),
				'content' => $note->get_content(),
				'updated_at' => $note->get_updated_at()?->format('d/m/Y H:i'),
			],
		]);
	}

	/**
	 * AJAX endpoint to persist video playback progress and evaluate automatic completion.
	 *
	 * @param int|string $course_id Course ID
	 * @param int|string $lesson_id Lesson ID
	 * @return void
	 */
	public function update_lesson_progress($course_id, $lesson_id)
	{
		if ($this->input->method() !== 'post') {
			json_response(['success' => false, 'message' => 'Método não permitido.'], 405);
			return;
		}

		$user_id = (int) $this->session->userdata('user_id');
		$watched_seconds = (int) ($this->get_input('watched_seconds') ?? 0);
		$duration_seconds = (int) ($this->get_input('duration_seconds') ?? 0);

		$use_case = new UpdateLessonPlaybackProgressUseCase(
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('course_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('enrollment_lesson_progress_model')
		);
		$result = $use_case->execute(
			$user_id,
			(int) $course_id,
			(int) $lesson_id,
			$watched_seconds,
			$duration_seconds
		);

		json_response([
			'success' => true,
			'data' => $result,
		]);
	}

	/**
	 * Return the immutable mandatory curriculum snapshot for a student enrollment.
	 *
	 * @param int $enrollment_id Enrollment ID
	 * @return void
	 */
	public function mandatory_curriculum(int $enrollment_id)
	{
		$user_id = (int) $this->session->userdata('user_id');
		$is_admin = (bool) $this->session->userdata('is_admin');

		$use_case = new GetEnrollmentMandatoryCurriculumUseCase(
			ModelFactory::make('enrollment_model'),
			ModelFactory::make('enrollment_curriculum_snapshot_model')
		);
		$snapshot = $use_case->execute($enrollment_id, $user_id, $is_admin);

		json_response([
			'enrollment_id' => $snapshot->get_enrollment_id(),
			'course_id' => $snapshot->get_course_id(),
			'class_id' => $snapshot->get_class_id(),
			'snapshot_version' => $snapshot->get_snapshot_version(),
			'total_required_modules' => $snapshot->get_total_required_modules(),
			'total_required_lessons' => $snapshot->get_total_required_lessons(),
			'total_required_blocks' => $snapshot->get_total_required_blocks(),
			'curriculum' => $snapshot->get_curriculum_snapshot(),
		]);
	}
}
