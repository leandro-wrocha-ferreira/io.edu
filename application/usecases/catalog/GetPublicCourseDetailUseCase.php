<?php

namespace app\usecases\catalog;

use app\domain\commercial\repositories\ProductRepositoryInterface;
use app\domain\course\repositories\CategoryRepositoryInterface;
use app\domain\course\repositories\CourseLessonRepositoryInterface;
use app\domain\course\repositories\CourseModuleRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\NotFoundException;
use DateTime;

/**
 * Use case for retrieving public course detail page data from database.
 */
class GetPublicCourseDetailUseCase
{
	private CourseRepositoryInterface $course_repository;
	private ProductRepositoryInterface $product_repository;
	private CategoryRepositoryInterface $category_repository;
	private CourseModuleRepositoryInterface $module_repository;
	private CourseLessonRepositoryInterface $lesson_repository;
	private ClassRepositoryInterface $class_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;

	/**
	 * Constructor.
	 *
	 * @param CourseRepositoryInterface $course_repository
	 * @param ProductRepositoryInterface $product_repository
	 * @param CategoryRepositoryInterface $category_repository
	 * @param CourseModuleRepositoryInterface $module_repository
	 * @param CourseLessonRepositoryInterface $lesson_repository
	 * @param ClassRepositoryInterface $class_repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 */
	public function __construct(
		CourseRepositoryInterface $course_repository,
		ProductRepositoryInterface $product_repository,
		CategoryRepositoryInterface $category_repository,
		CourseModuleRepositoryInterface $module_repository,
		CourseLessonRepositoryInterface $lesson_repository,
		ClassRepositoryInterface $class_repository,
		EnrollmentRepositoryInterface $enrollment_repository
	)
	{
		$this->course_repository = $course_repository;
		$this->product_repository = $product_repository;
		$this->category_repository = $category_repository;
		$this->module_repository = $module_repository;
		$this->lesson_repository = $lesson_repository;
		$this->class_repository = $class_repository;
		$this->enrollment_repository = $enrollment_repository;
	}

	/**
	 * Load full public course details, curriculum syllabus, classes, and student enrollment status.
	 *
	 * @param int $course_id Course ID
	 * @param int|null $user_id Optional authenticated user ID
	 * @return array<string, mixed>
	 * @throws NotFoundException When course is not found or not active/available for sale
	 */
	public function execute(int $course_id, ?int $user_id = null): array
	{
		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null || !$course->get_status()->is_active() || !$course->is_available_for_sale()) {
			throw new NotFoundException("Course not found");
		}

		$product = $this->product_repository->find_by_course_id($course_id);
		if ($product === null) {
			throw new NotFoundException("Course not found");
		}

		$category = $this->category_repository->find_by_id($course->get_category_id());

		$modules = $this->module_repository->find_by_course_id($course_id, true);
		$curriculum = [];
		$total_lessons = 0;

		foreach ($modules as $module) {
			$lessons = $this->lesson_repository->find_by_module_id((int) $module->get_id(), true);
			$total_lessons += count($lessons);
			$curriculum[] = [
				'module' => $module,
				'lessons' => $lessons,
			];
		}

		$open_classes = $this->filter_eligible_classes($this->class_repository->find_open_by_course_id($course_id));
		$existing_enrollment = $user_id !== null && $user_id > 0
			? $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id)
			: null;

		return [
			'course' => $course,
			'product' => $product,
			'category' => $category,
			'curriculum' => $curriculum,
			'total_modules' => count($curriculum),
			'total_lessons' => $total_lessons,
			'open_classes' => $open_classes,
			'existing_enrollment' => $existing_enrollment,
		];
	}

	/**
	 * Filter classes within active enrollment window and available seats.
	 *
	 * @param array<\app\domain\course_class\CourseClass> $classes Open classes
	 * @return array<array<string, mixed>>
	 */
	private function filter_eligible_classes(array $classes): array
	{
		$now = new DateTime();
		$eligible = [];

		foreach ($classes as $course_class) {
			if ($course_class->get_enrollment_starts_at() !== null && $course_class->get_enrollment_starts_at() > $now) {
				continue;
			}
			if ($course_class->get_enrollment_ends_at() !== null && $course_class->get_enrollment_ends_at() < $now) {
				continue;
			}

			$limit = $course_class->get_enrollment_limit();
			$remaining_seats = null;
			if ($limit->is_limited() && $limit->get_max_students() !== null) {
				$occupied = $this->enrollment_repository->count_occupied_seats_by_class((int) $course_class->get_id());
				$remaining_seats = max(0, $limit->get_max_students() - $occupied);
				if ($remaining_seats <= 0) {
					continue;
				}
			}

			$eligible[] = [
				'class' => $course_class,
				'remaining_seats' => $remaining_seats,
			];
		}

		return $eligible;
	}
}
