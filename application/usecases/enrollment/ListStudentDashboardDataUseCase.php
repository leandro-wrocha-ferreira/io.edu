<?php

namespace app\usecases\enrollment;

use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentCurriculumSnapshotRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentStatus;

/**
 * Use case for loading dynamic student dashboard data from database enrollments and snapshots.
 */
class ListStudentDashboardDataUseCase
{
	private EnrollmentRepositoryInterface $enrollment_repository;
	private EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository;
	private CourseRepositoryInterface $course_repository;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository
	 * @param CourseRepositoryInterface $course_repository
	 */
	public function __construct(
		EnrollmentRepositoryInterface $enrollment_repository,
		EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository,
		CourseRepositoryInterface $course_repository
	)
	{
		$this->enrollment_repository = $enrollment_repository;
		$this->snapshot_repository = $snapshot_repository;
		$this->course_repository = $course_repository;
	}

	/**
	 * Load student enrollments, snapshots, and dashboard metrics.
	 *
	 * @param int $user_id Student user ID
	 * @return array<string, mixed>
	 */
	public function execute(int $user_id): array
	{
		$enrollments = $this->enrollment_repository->find_all_by_user($user_id);
		$active_items = [];
		$pending_items = [];
		$total_hours = 0;

		foreach ($enrollments as $enrollment) {
			$course = $this->course_repository->find_by_id($enrollment->get_course_id());
			if ($course === null) {
				continue;
			}

			$snapshot = $this->snapshot_repository->find_by_enrollment_id((int) $enrollment->get_id());
			$item = [
				'enrollment' => $enrollment,
				'course' => $course,
				'snapshot' => $snapshot,
			];

			if ($enrollment->is_currently_active()) {
				$active_items[] = $item;
				$total_hours += (int) ($course->get_workload()->get_hours() ?? 0);
			} elseif ((string) $enrollment->get_status() === EnrollmentStatus::PENDING_PAYMENT) {
				$pending_items[] = $item;
			}
		}

		return [
			'active_enrollments' => $active_items,
			'pending_enrollments' => $pending_items,
			'metrics' => [
				'active_count' => count($active_items),
				'pending_count' => count($pending_items),
				'total_hours' => $total_hours,
			],
		];
	}
}
