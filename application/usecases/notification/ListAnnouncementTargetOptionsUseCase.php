<?php

namespace app\usecases\notification;

use app\domain\course\Course;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course_class\CourseClass;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\identity\Role;
use app\domain\identity\User;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\repositories\RoleRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;

/**
 * Use case for providing form target options and AJAX student lists for announcements.
 */
class ListAnnouncementTargetOptionsUseCase
{
	private CourseRepositoryInterface $course_repository;
	private ClassRepositoryInterface $class_repository;
	private RoleRepositoryInterface $role_repository;
	private UserRepositoryInterface $user_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;

	/**
	 * Constructor.
	 *
	 * @param CourseRepositoryInterface $course_repository Course repository
	 * @param ClassRepositoryInterface $class_repository Class repository
	 * @param RoleRepositoryInterface $role_repository Role repository
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 */
	public function __construct(
		CourseRepositoryInterface $course_repository,
		ClassRepositoryInterface $class_repository,
		RoleRepositoryInterface $role_repository,
		UserRepositoryInterface $user_repository,
		EnrollmentRepositoryInterface $enrollment_repository
	)
	{
		$this->course_repository = $course_repository;
		$this->class_repository = $class_repository;
		$this->role_repository = $role_repository;
		$this->user_repository = $user_repository;
		$this->enrollment_repository = $enrollment_repository;
	}

	/**
	 * Fetch target selection options or eligible student candidates for announcement creation.
	 *
	 * @param string|null $mode Optional query mode ('students' to resolve students only)
	 * @param int|null $course_id Optional course filter for enrolled students
	 * @param int|null $class_id Optional class filter for enrolled students
	 * @param string $search Optional search term for student filtering
	 * @param int $limit Maximum student candidates returned
	 * @return array{courses: array<Course>, classes: array<CourseClass>, admin_roles: array<Role>, students: array<User>}
	 */
	public function execute(
		?string $mode = null,
		?int $course_id = null,
		?int $class_id = null,
		string $search = '',
		int $limit = 50
	): array
	{
		if ($mode === 'students') {
			return [
				'courses' => [],
				'classes' => [],
				'admin_roles' => [],
				'students' => $this->resolve_students($course_id, $class_id, $search, $limit),
			];
		}

		$courses = $this->course_repository->find_all();
		$classes_result = $this->class_repository->find_paginated(0, 500, '', 'name', 'ASC');
		$all_roles = $this->role_repository->find_all();

		$admin_roles = array_values(array_filter(
			$all_roles,
			static fn(Role $role): bool => $role->get_slug() !== RoleSlug::STUDENT
		));

		return [
			'courses' => $courses,
			'classes' => $classes_result['data'] ?? [],
			'admin_roles' => $admin_roles,
			'students' => $this->resolve_students($course_id, $class_id, $search, $limit),
		];
	}

	/**
	 * Resolve eligible students either within a course/class enrollment or globally.
	 *
	 * @param int|null $course_id Optional course ID
	 * @param int|null $class_id Optional class ID
	 * @param string $search Optional name/email filter
	 * @param int $limit Maximum results
	 * @return array<User>
	 */
	private function resolve_students(?int $course_id, ?int $class_id, string $search, int $limit): array
	{
		$trimmed_search = trim($search);
		$has_course = $course_id !== null && $course_id > 0;
		$has_class = $class_id !== null && $class_id > 0;

		if ($has_course || $has_class) {
			$students = $this->enrollment_repository->find_active_students_by_course_or_class(
				$has_course ? $course_id : null,
				$has_class ? $class_id : null
			);

			if ($trimmed_search !== '') {
				$students = array_values(array_filter($students, static function (User $student) use ($trimmed_search): bool {
					return stripos($student->get_name(), $trimmed_search) !== false
						|| stripos((string) $student->get_email(), $trimmed_search) !== false;
				}));
			}

			return array_slice($students, 0, max(1, $limit));
		}

		return $this->user_repository->search_active_students($trimmed_search, $limit);
	}
}
