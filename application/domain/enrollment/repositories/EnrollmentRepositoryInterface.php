<?php

namespace app\domain\enrollment\repositories;

use app\domain\enrollment\Enrollment;

/**
 * Repository interface for Enrollment persistence.
 */
interface EnrollmentRepositoryInterface
{
	/**
	 * Find an enrollment by ID.
	 *
	 * @param int $id Enrollment ID
	 * @return Enrollment|null
	 */
	public function find_by_id(int $id): ?Enrollment;

	/**
	 * Find an enrollment by originating order ID.
	 *
	 * @param int $order_id Order ID
	 * @return Enrollment|null
	 */
	public function find_by_order_id(int $order_id): ?Enrollment;

	/**
	 * Find all enrollments linked to an originating order ID.
	 *
	 * @param int $order_id Order ID
	 * @return array<Enrollment>
	 */
	public function find_all_by_order_id(int $order_id): array;

	/**
	 * Find an enrollment by subscription ID.
	 *
	 * @param int $subscription_id Subscription ID
	 * @return Enrollment|null
	 */
	public function find_by_subscription_id(int $subscription_id): ?Enrollment;

	/**
	 * Find an active or pending_payment enrollment for user and course.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @return Enrollment|null
	 */
	public function find_active_or_pending_by_user_and_course(int $user_id, int $course_id): ?Enrollment;

	/**
	 * Find all non-deleted enrollments belonging to a student.
	 *
	 * @param int $user_id Student user ID
	 * @return array<Enrollment>
	 */
	public function find_all_by_user(int $user_id): array;

	/**
	 * Count occupied seats (active or pending_payment) in a course class.
	 *
	 * @param int $class_id Course class ID
	 * @return int
	 */
	public function count_occupied_seats_by_class(int $class_id): int;

	/**
	 * Save (insert or update) an enrollment.
	 *
	 * @param Enrollment $enrollment Enrollment entity
	 * @return Enrollment
	 */
	public function save(Enrollment $enrollment): Enrollment;

	/**
	 * Find distinct active user IDs with an active enrollment in a course or class.
	 *
	 * @param int|null $course_id Optional course ID
	 * @param int|null $class_id Optional class ID
	 * @return array<int> Distinct active student user IDs
	 */
	public function find_active_student_ids_by_course_or_class(?int $course_id, ?int $class_id): array;

	/**
	 * Find distinct active student User entities with an active enrollment in a course or class.
	 *
	 * @param int|null $course_id Optional course ID
	 * @param int|null $class_id Optional class ID
	 * @return array<\app\domain\identity\User> Distinct active student entities
	 */
	public function find_active_students_by_course_or_class(?int $course_id, ?int $class_id): array;
}
