<?php

namespace tests\unit\mocks\repositories;

use app\domain\enrollment\EnrollmentLessonProgress;
use app\domain\enrollment\repositories\EnrollmentLessonProgressRepositoryInterface;

/**
 * In-memory mock repository for EnrollmentLessonProgressRepositoryInterface.
 */
class MockEnrollmentLessonProgressRepository implements EnrollmentLessonProgressRepositoryInterface
{
	/** @var array<int, EnrollmentLessonProgress> */
	private array $items = [];

	private int $next_id = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_id(int $enrollment_id): array
	{
		$results = [];
		foreach ($this->items as $progress) {
			if ($progress->get_enrollment_id() === $enrollment_id) {
				$results[] = $progress;
			}
		}
		return $results;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_and_lesson(int $enrollment_id, int $lesson_id): ?EnrollmentLessonProgress
	{
		foreach ($this->items as $progress) {
			if ($progress->get_enrollment_id() === $enrollment_id && $progress->get_lesson_id() === $lesson_id) {
				return $progress;
			}
		}
		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(EnrollmentLessonProgress $progress): EnrollmentLessonProgress
	{
		$id = $progress->get_id();
		if ($id === null) {
			$id = $this->next_id++;
			$saved = EnrollmentLessonProgress::create(
				$progress->get_enrollment_id(),
				$progress->get_lesson_id(),
				$progress->is_completed(),
				$progress->get_completed_at(),
				$progress->get_watched_seconds(),
				$progress->get_last_accessed_at(),
				$id,
				$progress->get_created_at(),
				$progress->get_updated_at()
			);
			$this->items[$id] = $saved;
			return $saved;
		}

		$this->items[$id] = $progress;
		return $progress;
	}
}
