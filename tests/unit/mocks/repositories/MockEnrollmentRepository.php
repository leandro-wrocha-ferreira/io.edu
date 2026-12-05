<?php

namespace tests\unit\mocks\repositories;

use app\domain\enrollment\Enrollment;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\identity\User;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\identity\value_objects\Email;
use app\domain\identity\value_objects\Password;
use app\models\dtos\EnrollmentDatabase;
use app\models\mappers\EnrollmentMapper;

/**
 * Shared mock repository for Enrollment tests.
 */
class MockEnrollmentRepository implements EnrollmentRepositoryInterface
{
	/** @var array<int, array<string, mixed>> */
	private array $rows = [];
	private int $auto_increment = 1;
	private ?UserRepositoryInterface $user_repository;

	/**
	 * Constructor.
	 *
	 * @param UserRepositoryInterface|null $user_repository Optional user repository for student joins
	 */
	public function __construct(?UserRepositoryInterface $user_repository = null)
	{
		$this->user_repository = $user_repository;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_id(int $id): ?Enrollment
	{
		if (!isset($this->rows[$id]) || !empty($this->rows[$id]['deleted_at'])) {
			return null;
		}

		return EnrollmentMapper::to_entity(new EnrollmentDatabase($this->rows[$id]));
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_order_id(int $order_id): ?Enrollment
	{
		foreach ($this->rows as $row) {
			if ($row['order_id'] === $order_id && empty($row['deleted_at'])) {
				return EnrollmentMapper::to_entity(new EnrollmentDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_order_id(int $order_id): array
	{
		$matched = [];
		foreach ($this->rows as $row) {
			if ($row['order_id'] === $order_id && empty($row['deleted_at'])) {
				$matched[] = $row;
			}
		}

		return EnrollmentMapper::to_entities($matched);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_subscription_id(int $subscription_id): ?Enrollment
	{
		foreach ($this->rows as $row) {
			if ($row['subscription_id'] === $subscription_id && empty($row['deleted_at'])) {
				return EnrollmentMapper::to_entity(new EnrollmentDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_active_or_pending_by_user_and_course(int $user_id, int $course_id): ?Enrollment
	{
		foreach (array_reverse($this->rows) as $row) {
			if (
				$row['user_id'] === $user_id
				&& $row['course_id'] === $course_id
				&& in_array($row['status'], [EnrollmentStatus::ACTIVE, EnrollmentStatus::PENDING_PAYMENT], true)
				&& empty($row['deleted_at'])
			) {
				return EnrollmentMapper::to_entity(new EnrollmentDatabase($row));
			}
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_all_by_user(int $user_id): array
	{
		$matched = [];
		foreach ($this->rows as $row) {
			if ($row['user_id'] === $user_id && empty($row['deleted_at'])) {
				$matched[] = $row;
			}
		}

		return EnrollmentMapper::to_entities($matched);
	}

	/**
	 * {@inheritDoc}
	 */
	public function count_occupied_seats_by_class(int $class_id): int
	{
		$count = 0;
		foreach ($this->rows as $row) {
			if (
				$row['class_id'] === $class_id
				&& in_array($row['status'], [EnrollmentStatus::ACTIVE, EnrollmentStatus::PENDING_PAYMENT], true)
				&& empty($row['deleted_at'])
			) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(Enrollment $enrollment): Enrollment
	{
		if ($enrollment->get_id() === null) {
			$id = $this->auto_increment++;
			$data = EnrollmentMapper::to_database_create($enrollment);
			$data['id'] = $id;
			$data['created_at'] = date('Y-m-d H:i:s');
			$data['updated_at'] = date('Y-m-d H:i:s');
			$data['deleted_at'] = null;
			$this->rows[$id] = $data;
			return $this->find_by_id($id);
		}

		$id = $enrollment->get_id();
		$data = EnrollmentMapper::to_database_update($enrollment);
		$this->rows[$id] = array_merge($this->rows[$id], $data, ['updated_at' => date('Y-m-d H:i:s')]);
		return $this->find_by_id($id);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_active_student_ids_by_course_or_class(?int $course_id, ?int $class_id): array
	{
		if (($course_id === null || $course_id <= 0) && ($class_id === null || $class_id <= 0)) {
			return [];
		}

		$user_ids = [];
		foreach ($this->rows as $row) {
			if (!empty($row['deleted_at']) || $row['status'] !== EnrollmentStatus::ACTIVE) {
				continue;
			}
			if ($class_id !== null && $class_id > 0 && (int) ($row['class_id'] ?? 0) !== $class_id) {
				continue;
			}
			if ($course_id !== null && $course_id > 0 && (int) $row['course_id'] !== $course_id) {
				continue;
			}

			$user_id = (int) $row['user_id'];
			if ($this->user_repository !== null) {
				$user = $this->user_repository->find_by_id($user_id);
				if ($user === null || !$user->is_active() || $user->is_deleted()) {
					continue;
				}
			}

			$user_ids[$user_id] = $user_id;
		}

		return array_values($user_ids);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_active_students_by_course_or_class(?int $course_id, ?int $class_id): array
	{
		$user_ids = $this->find_active_student_ids_by_course_or_class($course_id, $class_id);
		$students = [];

		foreach ($user_ids as $user_id) {
			if ($this->user_repository !== null) {
				$user = $this->user_repository->find_by_id($user_id);
				if ($user !== null && $user->is_active() && !$user->is_deleted()) {
					$students[] = $user;
				}
			} else {
				$students[] = User::create(
					'Student #' . $user_id,
					new Email('student' . $user_id . '@ioedu.com.br'),
					Password::from_hash(password_hash('Secret@123', PASSWORD_BCRYPT)),
					$user_id
				);
			}
		}

		usort($students, static fn(User $first, User $second): int => strcmp($first->get_name(), $second->get_name()));

		return $students;
	}
}
