<?php

namespace app\usecases\enrollment;

use app\domain\course\repositories\CourseLessonRepositoryInterface;
use app\domain\course\repositories\CourseModuleRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course\repositories\LessonBlockRepositoryInterface;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\course_class\value_objects\ClassStatus;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\EnrollmentCurriculumSnapshot;
use app\domain\enrollment\repositories\EnrollmentCurriculumSnapshotRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use DateTime;

/**
 * Use case for creating an Enrollment along with an immutable snapshot of mandatory course content.
 */
class CreateEnrollmentWithSnapshotUseCase
{
	private EnrollmentRepositoryInterface $enrollment_repository;
	private EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository;
	private CourseRepositoryInterface $course_repository;
	private ClassRepositoryInterface $class_repository;
	private CourseModuleRepositoryInterface $module_repository;
	private CourseLessonRepositoryInterface $lesson_repository;
	private LessonBlockRepositoryInterface $block_repository;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepositoryInterface $enrollment_repository
	 * @param EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository
	 * @param CourseRepositoryInterface $course_repository
	 * @param ClassRepositoryInterface $class_repository
	 * @param CourseModuleRepositoryInterface $module_repository
	 * @param CourseLessonRepositoryInterface $lesson_repository
	 * @param LessonBlockRepositoryInterface $block_repository
	 */
	public function __construct(
		EnrollmentRepositoryInterface $enrollment_repository,
		EnrollmentCurriculumSnapshotRepositoryInterface $snapshot_repository,
		CourseRepositoryInterface $course_repository,
		ClassRepositoryInterface $class_repository,
		CourseModuleRepositoryInterface $module_repository,
		CourseLessonRepositoryInterface $lesson_repository,
		LessonBlockRepositoryInterface $block_repository
	)
	{
		$this->enrollment_repository = $enrollment_repository;
		$this->snapshot_repository = $snapshot_repository;
		$this->course_repository = $course_repository;
		$this->class_repository = $class_repository;
		$this->module_repository = $module_repository;
		$this->lesson_repository = $lesson_repository;
		$this->block_repository = $block_repository;
	}

	/**
	 * Create an enrollment and capture its immutable mandatory curriculum snapshot.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param EnrollmentOrigin $origin Acquisition origin
	 * @param int|null $class_id Optional class ID
	 * @param int|null $order_id Optional order ID
	 * @param int|null $subscription_id Optional subscription ID
	 * @param bool $activate_immediately Whether to activate immediately (e.g. free or manual)
	 * @return array{enrollment: Enrollment, snapshot: EnrollmentCurriculumSnapshot}
	 * @throws NotFoundException When course or class is not found
	 * @throws ValidationException When class is not accepting enrollments
	 * @throws ConflictException When student is already enrolled or class is full
	 */
	public function execute(
		int $user_id,
		int $course_id,
		EnrollmentOrigin $origin,
		?int $class_id = null,
		?int $order_id = null,
		?int $subscription_id = null,
		bool $activate_immediately = false
	): array
	{
		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null) {
			throw new NotFoundException("Course not found");
		}

		$existing = $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id);
		if ($existing !== null) {
			throw new ConflictException("Student is already enrolled in this course");
		}

		$this->validate_and_lock_class($course_id, $class_id);

		$initial_status = $activate_immediately ? EnrollmentStatus::active() : EnrollmentStatus::pending_payment();
		$enrollment = Enrollment::create(
			$user_id,
			$course_id,
			$origin,
			$initial_status,
			$class_id,
			$order_id,
			$subscription_id
		);

		if ($activate_immediately) {
			$expires_at = $this->calculate_course_expiration($course->get_access_period()->get_type(), $course->get_access_period()->get_days());
			$enrollment->activate($expires_at);
		}

		$saved_enrollment = $this->enrollment_repository->save($enrollment);
		$enrollment_id = (int) $saved_enrollment->get_id();

		$existing_snapshot = $this->snapshot_repository->find_by_enrollment_id($enrollment_id);
		if ($existing_snapshot !== null) {
			return [
				'enrollment' => $saved_enrollment,
				'snapshot' => $existing_snapshot,
			];
		}

		$tree = $this->build_mandatory_curriculum_tree(
			$course_id,
			$class_id,
			$course->get_video_min_completion_percentage()
		);

		$snapshot = EnrollmentCurriculumSnapshot::create(
			$enrollment_id,
			$course_id,
			$class_id,
			$tree
		);
		$saved_snapshot = $this->snapshot_repository->save($snapshot);

		return [
			'enrollment' => $saved_enrollment,
			'snapshot' => $saved_snapshot,
		];
	}

	/**
	 * Validate class availability and lock row for seat capacity check.
	 *
	 * @param int $course_id Course ID
	 * @param int|null $class_id Selected class ID
	 * @return void
	 * @throws NotFoundException
	 * @throws ValidationException
	 * @throws ConflictException
	 */
	public function validate_and_lock_class(int $course_id, ?int $class_id): void
	{
		if ($class_id === null || $class_id <= 0) {
			$total_classes = $this->class_repository->count_by_course_id($course_id);
			if ($total_classes > 0) {
				$open_classes = $this->class_repository->find_open_by_course_id($course_id);
				$now = new DateTime();
				foreach ($open_classes as $open_class) {
					if ($open_class->get_enrollment_starts_at() !== null && $open_class->get_enrollment_starts_at() > $now) {
						continue;
					}
					if ($open_class->get_enrollment_ends_at() !== null && $open_class->get_enrollment_ends_at() < $now) {
						continue;
					}
					$limit = $open_class->get_enrollment_limit();
					if ($limit->is_limited() && $limit->get_max_students() !== null) {
						$occupied = $this->enrollment_repository->count_occupied_seats_by_class((int) $open_class->get_id());
						if ($occupied >= $limit->get_max_students()) {
							continue;
						}
					}
					throw new ValidationException("Selected class is required for this course");
				}
				throw new ValidationException("No open class available for enrollment");
			}
			return;
		}

		$course_class = $this->class_repository->find_by_id_for_update($class_id);
		if ($course_class === null || $course_class->get_course_id() !== $course_id) {
			throw new NotFoundException("Course class not found");
		}

		if ((string) $course_class->get_status() !== ClassStatus::OPEN_ENROLLMENT) {
			throw new ValidationException("Selected class is not accepting enrollments");
		}

		$now = new DateTime();
		if ($course_class->get_enrollment_starts_at() !== null && $course_class->get_enrollment_starts_at() > $now) {
			throw new ValidationException("Selected class is not accepting enrollments");
		}
		if ($course_class->get_enrollment_ends_at() !== null && $course_class->get_enrollment_ends_at() < $now) {
			throw new ValidationException("Selected class is not accepting enrollments");
		}

		$limit = $course_class->get_enrollment_limit();
		if ($limit->is_limited() && $limit->get_max_students() !== null) {
			$occupied = $this->enrollment_repository->count_occupied_seats_by_class($class_id);
			if ($occupied >= $limit->get_max_students()) {
				throw new ConflictException("Selected class has reached maximum student capacity");
			}
		}
	}

	/**
	 * Build the hierarchical mandatory curriculum tree (published modules -> published lessons -> required blocks).
	 *
	 * @param int $course_id Course ID
	 * @param int|null $class_id Class ID
	 * @param int $video_min_completion Video minimum completion percentage
	 * @return array<string, mixed>
	 */
	private function build_mandatory_curriculum_tree(int $course_id, ?int $class_id, int $video_min_completion): array
	{
		$published_modules = $this->module_repository->find_by_course_id($course_id, true);
		$snapshot_modules = [];

		foreach ($published_modules as $module) {
			$module_id = (int) $module->get_id();
			$published_lessons = $this->lesson_repository->find_by_module_id($module_id, true);
			$snapshot_lessons = [];

			foreach ($published_lessons as $lesson) {
				$lesson_id = (int) $lesson->get_id();
				$blocks = $this->block_repository->find_by_lesson_id($lesson_id);
				$snapshot_blocks = [];

				foreach ($blocks as $block) {
					if (!$block->is_required()) {
						continue;
					}

					$block_entry = [
						'block_id' => (int) $block->get_id(),
						'type' => $block->get_type(),
						'is_required' => true,
						'sort_order' => $block->get_sort_order(),
						'title' => $this->extract_block_title($block->get_payload(), $block->get_type()),
					];

					if ($block->get_type() === 'video') {
						$block_entry['min_completion_percentage'] = $video_min_completion;
					}

					$snapshot_blocks[] = $block_entry;
				}

				if (empty($snapshot_blocks)) {
					continue;
				}

				$snapshot_lessons[] = [
					'lesson_id' => $lesson_id,
					'title' => $lesson->get_title(),
					'sort_order' => $lesson->get_sort_order(),
					'blocks' => $snapshot_blocks,
				];
			}

			if (empty($snapshot_lessons)) {
				continue;
			}

			$snapshot_modules[] = [
				'module_id' => $module_id,
				'title' => $module->get_title(),
				'sort_order' => $module->get_sort_order(),
				'lessons' => $snapshot_lessons,
			];
		}

		return [
			'course_id' => $course_id,
			'class_id' => $class_id,
			'captured_at' => (new DateTime())->format(DateTime::ATOM),
			'video_min_completion_percentage' => $video_min_completion,
			'modules' => $snapshot_modules,
		];
	}

	/**
	 * Extract readable title from block payload.
	 *
	 * @param array<string, mixed> $payload Block payload
	 * @param string $type Block type
	 * @return string
	 */
	private function extract_block_title(array $payload, string $type): string
	{
		if (!empty($payload['title'])) {
			return (string) $payload['title'];
		}
		if (!empty($payload['filename'])) {
			return (string) $payload['filename'];
		}

		return ucfirst($type);
	}

	/**
	 * Calculate course access expiration timestamp.
	 *
	 * @param string $period_type Access period type ('lifetime'|'limited_time')
	 * @param int|null $access_days Access duration in days
	 * @return DateTime|null
	 */
	private function calculate_course_expiration(string $period_type, ?int $access_days): ?DateTime
	{
		if ($period_type === 'lifetime' || $access_days === null || $access_days <= 0) {
			return null;
		}

		return (new DateTime())->modify('+' . $access_days . ' days');
	}
}
