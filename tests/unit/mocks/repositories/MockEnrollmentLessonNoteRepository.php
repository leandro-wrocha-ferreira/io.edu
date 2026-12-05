<?php

namespace tests\unit\mocks\repositories;

use app\domain\enrollment\EnrollmentLessonNote;
use app\domain\enrollment\repositories\EnrollmentLessonNoteRepositoryInterface;

/**
 * In-memory mock repository for EnrollmentLessonNoteRepositoryInterface.
 */
class MockEnrollmentLessonNoteRepository implements EnrollmentLessonNoteRepositoryInterface
{
	/** @var array<int, EnrollmentLessonNote> */
	private array $items = [];

	private int $next_id = 1;

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_and_lesson(int $enrollment_id, int $lesson_id): ?EnrollmentLessonNote
	{
		foreach ($this->items as $note) {
			if ($note->get_enrollment_id() === $enrollment_id && $note->get_lesson_id() === $lesson_id) {
				return $note;
			}
		}
		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(EnrollmentLessonNote $note): EnrollmentLessonNote
	{
		$id = $note->get_id();
		if ($id === null) {
			$id = $this->next_id++;
			$saved = EnrollmentLessonNote::create(
				$note->get_enrollment_id(),
				$note->get_lesson_id(),
				$note->get_content(),
				$id,
				$note->get_created_at(),
				$note->get_updated_at()
			);
			$this->items[$id] = $saved;
			return $saved;
		}

		$this->items[$id] = $note;
		return $note;
	}
}
