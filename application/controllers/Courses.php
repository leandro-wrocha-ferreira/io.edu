<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\factories\ModelFactory;
use app\usecases\catalog\GetPublicCourseDetailUseCase;
use app\usecases\catalog\ListActiveCatalogCoursesUseCase;

/**
 * Courses Public Controller
 *
 * Handles public course catalog discovery, faceted filtering,
 * and comprehensive course detail landing pages.
 */
class Courses extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Course catalog & discovery page.
	 *
	 * @return void
	 */
	public function index()
	{
		$filters = [
			'search' => (string) ($this->input->get('busca') ?? ''),
			'category_id' => $this->input->get('categoria') ? (int) $this->input->get('categoria') : null,
			'sort' => (string) ($this->input->get('ordenar') ?? 'recentes'),
		];

		$use_case = new ListActiveCatalogCoursesUseCase(
			ModelFactory::make('course_model'),
			ModelFactory::make('product_model'),
			ModelFactory::make('category_model')
		);
		$catalog = $use_case->execute($filters);

		$data = [
			'title' => 'Catálogo de Cursos & Formações — ' . get_institution_name(),
			'page_name' => 'public/catalog',
			'page_js' => 'student/cart.js',
			'courses' => $catalog['courses'],
			'categories' => $catalog['categories'],
			'total_courses' => $catalog['total'],
			'filters' => $filters,
		];

		$this->load->view('layout/public', $data);
	}

	/**
	 * Course details & syllabus presentation page.
	 *
	 * @param int|null $course_id Identifier of the course
	 * @return void
	 */
	public function detail(?int $course_id = null)
	{
		$user_id = $this->session->userdata('logged_in') ? (int) $this->session->userdata('user_id') : null;

		$use_case = new GetPublicCourseDetailUseCase(
			ModelFactory::make('course_model'),
			ModelFactory::make('product_model'),
			ModelFactory::make('category_model'),
			ModelFactory::make('course_module_model'),
			ModelFactory::make('course_lesson_model'),
			ModelFactory::make('course_class_model'),
			ModelFactory::make('enrollment_model')
		);

		$detail = $use_case->execute((int) $course_id, $user_id);

		$data = [
			'title' => $detail['course']->get_title() . ' — ' . get_institution_name(),
			'page_name' => 'public/courses/detail',
			'page_js' => 'student/cart.js',
			'course_id' => $course_id,
			'course' => $detail['course'],
			'product' => $detail['product'],
			'category' => $detail['category'],
			'curriculum' => $detail['curriculum'],
			'total_modules' => $detail['total_modules'],
			'total_lessons' => $detail['total_lessons'],
			'open_classes' => $detail['open_classes'],
			'existing_enrollment' => $detail['existing_enrollment'],
		];

		$this->load->view('layout/public', $data);
	}
}
