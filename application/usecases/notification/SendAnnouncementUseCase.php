<?php

namespace app\usecases\notification;

use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\course_class\repositories\ClassRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\constants\RoleSlug;
use app\domain\identity\repositories\RoleRepositoryInterface;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\notification\Announcement;
use app\domain\notification\repositories\AnnouncementRepositoryInterface;
use app\domain\notification\value_objects\AnnouncementPriority;
use app\domain\notification\value_objects\TargetType;
use app\domain\queue\QueueInterface;
use app\domain\queue\value_objects\QueueName;
use app\infrastructure\database\TransactionInterface;
use app\usecases\notification\jobs\DispatchAnnouncementNotificationsJob;

/**
 * Use case for publishing a multi-target announcement with per-recipient read tracking.
 */
class SendAnnouncementUseCase
{
	private AnnouncementRepositoryInterface $announcement_repository;
	private UserRepositoryInterface $user_repository;
	private RoleRepositoryInterface $role_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;
	private CourseRepositoryInterface $course_repository;
	private ClassRepositoryInterface $class_repository;
	private TransactionInterface $transaction;
	private QueueInterface $queue;

	/**
	 * Constructor.
	 *
	 * @param AnnouncementRepositoryInterface $announcement_repository Announcement repository
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param RoleRepositoryInterface $role_repository Role repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 * @param CourseRepositoryInterface $course_repository Course repository
	 * @param ClassRepositoryInterface $class_repository Class repository
	 * @param TransactionInterface $transaction Database transaction manager
	 * @param QueueInterface $queue Asynchronous queue port
	 */
	public function __construct(
		AnnouncementRepositoryInterface $announcement_repository,
		UserRepositoryInterface $user_repository,
		RoleRepositoryInterface $role_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		CourseRepositoryInterface $course_repository,
		ClassRepositoryInterface $class_repository,
		TransactionInterface $transaction,
		QueueInterface $queue
	)
	{
		$this->announcement_repository = $announcement_repository;
		$this->user_repository = $user_repository;
		$this->role_repository = $role_repository;
		$this->enrollment_repository = $enrollment_repository;
		$this->course_repository = $course_repository;
		$this->class_repository = $class_repository;
		$this->transaction = $transaction;
		$this->queue = $queue;
	}

	/**
	 * Resolve eligible recipients, persist announcement and recipients atomically, and dispatch async hook.
	 *
	 * @param int $sender_id Authenticated sender user ID
	 * @param string $title Announcement title
	 * @param string $body Announcement message body
	 * @param string $priority Priority slug ('normal', 'important', 'urgent')
	 * @param string $target_type TargetType slug
	 * @param int|null $target_course_id Optional target course ID
	 * @param int|null $target_class_id Optional target class ID
	 * @param int|null $target_role_id Optional target administrative role ID
	 * @param int|null $recipient_user_id Optional single student ID
	 * @param array<int|string> $recipient_user_ids Optional selected student IDs
	 * @return Announcement
	 * @throws ValidationException When validation fails or no eligible recipients are found
	 * @throws NotFoundException When referenced user, course, class, or role does not exist
	 */
	public function execute(
		int $sender_id,
		string $title,
		string $body,
		string $priority,
		string $target_type,
		?int $target_course_id = null,
		?int $target_class_id = null,
		?int $target_role_id = null,
		?int $recipient_user_id = null,
		array $recipient_user_ids = []
	): Announcement
	{
		$priority_vo = new AnnouncementPriority($priority);
		$target_type_vo = new TargetType($target_type);

		$normalized_course_id = ($target_course_id !== null && $target_course_id > 0) ? $target_course_id : null;
		$normalized_class_id = ($target_class_id !== null && $target_class_id > 0) ? $target_class_id : null;
		$normalized_role_id = ($target_role_id !== null && $target_role_id > 0) ? $target_role_id : null;

		$target_slug = (string) $target_type_vo;
		if ($target_slug === TargetType::ALL_STUDENTS || $target_slug === TargetType::SINGLE_STUDENT) {
			$normalized_course_id = null;
			$normalized_class_id = null;
			$normalized_role_id = null;
		} elseif ($target_slug === TargetType::ADMIN_ROLE) {
			$normalized_course_id = null;
			$normalized_class_id = null;
		} else {
			$normalized_role_id = null;
		}

		// Validate Announcement domain invariants upfront before resolving recipients
		$announcement = Announcement::create(
			$sender_id,
			$title,
			$body,
			$priority_vo,
			$target_type_vo,
			$normalized_course_id,
			$normalized_class_id,
			$normalized_role_id
		);

		$resolved_ids = $this->resolve_recipients(
			$target_type_vo,
			$normalized_course_id,
			$normalized_class_id,
			$normalized_role_id,
			$recipient_user_id,
			$recipient_user_ids
		);

		$unique_recipient_ids = array_values(array_unique(array_filter(
			array_map('intval', $resolved_ids),
			static fn(int $user_id): bool => $user_id > 0
		)));

		if (empty($unique_recipient_ids)) {
			throw new ValidationException("No eligible recipients found for the selected target");
		}

		// Re-build entity if course ID was inferred from class ID
		if ($normalized_class_id !== null && $normalized_course_id === null) {
			$course_class = $this->class_repository->find_by_id($normalized_class_id);
			if ($course_class !== null) {
				$announcement = Announcement::create(
					$sender_id,
					$title,
					$body,
					$priority_vo,
					$target_type_vo,
					$course_class->get_course_id(),
					$normalized_class_id,
					null
				);
			}
		}

		return $this->transaction->run(function () use ($announcement, $unique_recipient_ids): Announcement {
			$created = $this->announcement_repository->create($announcement);
			$announcement_id = (int) $created->get_id();

			$this->announcement_repository->create_recipients_batch($announcement_id, $unique_recipient_ids);

			$this->queue->dispatch(
				DispatchAnnouncementNotificationsJob::class,
				[
					'announcement_id' => $announcement_id,
					'recipient_count' => count($unique_recipient_ids),
					'target_type' => (string) $created->get_target_type(),
				],
				QueueName::low()
			);

			return $created;
		});
	}

	/**
	 * Resolve eligible recipient user IDs according to the selected TargetType rule.
	 *
	 * @param TargetType $target_type Target audience Value Object
	 * @param int|null $course_id Course ID
	 * @param int|null $class_id Class ID
	 * @param int|null $role_id Role ID
	 * @param int|null $recipient_user_id Single student user ID
	 * @param array<int|string> $recipient_user_ids Selected student user IDs
	 * @return array<int>
	 * @throws NotFoundException When course, class, user, or role is not found
	 * @throws ValidationException When target input or eligibility fails
	 */
	private function resolve_recipients(
		TargetType $target_type,
		?int $course_id,
		?int $class_id,
		?int $role_id,
		?int $recipient_user_id,
		array $recipient_user_ids
	): array
	{
		switch ((string) $target_type) {
			case TargetType::ALL_STUDENTS:
				return $this->user_repository->find_active_ids_by_role_slug(RoleSlug::STUDENT);

			case TargetType::SINGLE_STUDENT:
				if ($recipient_user_id === null || $recipient_user_id <= 0) {
					throw new ValidationException("At least one student must be selected");
				}

				$student = $this->user_repository->find_by_id($recipient_user_id);
				if ($student === null || $student->is_deleted()) {
					throw new NotFoundException("User not found");
				}

				if (!$student->is_active() || !$student->has_role(RoleSlug::STUDENT)) {
					throw new ValidationException("No eligible recipients found for the selected target");
				}

				return [(int) $student->get_id()];

			case TargetType::SELECTED_CLASS_STUDENTS:
				$resolved_course_id = $this->validate_course_and_class($course_id, $class_id);

				$selected_ids = array_values(array_unique(array_filter(
					array_map('intval', $recipient_user_ids),
					static fn(int $user_id): bool => $user_id > 0
				)));

				if (empty($selected_ids)) {
					throw new ValidationException("At least one student must be selected");
				}

				$eligible_ids = $this->enrollment_repository->find_active_student_ids_by_course_or_class(
					$resolved_course_id,
					$class_id
				);

				$matched_ids = array_values(array_intersect($selected_ids, $eligible_ids));
				if (empty($matched_ids) || count($matched_ids) !== count($selected_ids)) {
					throw new ValidationException("No eligible recipients found for the selected target");
				}

				return $matched_ids;

			case TargetType::ALL_CLASS_STUDENTS:
				$resolved_course_id = $this->validate_course_and_class($course_id, $class_id);

				return $this->enrollment_repository->find_active_student_ids_by_course_or_class(
					$resolved_course_id,
					$class_id
				);

			case TargetType::ADMIN_ROLE:
				$role = $this->role_repository->find_by_id((int) $role_id);
				if ($role === null) {
					throw new NotFoundException("Role not found");
				}

				if ($role->get_slug() === RoleSlug::STUDENT) {
					throw new ValidationException("Selected role is not an administrative role");
				}

				return $this->user_repository->find_active_ids_by_role_id((int) $role->get_id());
		}

		return [];
	}

	/**
	 * Validate referenced course and/or class existence and relationship.
	 *
	 * @param int|null $course_id Optional course ID
	 * @param int|null $class_id Optional class ID
	 * @return int|null Resolved course ID
	 * @throws NotFoundException When course or class does not exist
	 * @throws ValidationException When class does not belong to selected course
	 */
	private function validate_course_and_class(?int $course_id, ?int $class_id): ?int
	{
		if ($course_id !== null) {
			$course = $this->course_repository->find_by_id($course_id);
			if ($course === null) {
				throw new NotFoundException("Course not found");
			}
		}

		if ($class_id !== null) {
			$course_class = $this->class_repository->find_by_id($class_id);
			if ($course_class === null) {
				throw new NotFoundException("Course class not found");
			}

			if ($course_id !== null && $course_class->get_course_id() !== $course_id) {
				throw new ValidationException("Selected class does not belong to the selected course");
			}

			if ($course_id === null) {
				return $course_class->get_course_id();
			}
		}

		return $course_id;
	}
}
