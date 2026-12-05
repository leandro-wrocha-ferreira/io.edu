<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\domain\enrollment\EnrollmentLessonNote;
use app\domain\enrollment\repositories\EnrollmentLessonNoteRepositoryInterface;
use app\models\dtos\EnrollmentLessonNoteDatabase;
use app\models\mappers\EnrollmentLessonNoteMapper;

/**
 * Enrollment lesson note model implementing EnrollmentLessonNoteRepositoryInterface.
 */
class Enrollment_lesson_note_model extends MY_Model implements EnrollmentLessonNoteRepositoryInterface
{
	protected string $table = 'enrollment_lesson_notes';

	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_enrollment_and_lesson(int $enrollment_id, int $lesson_id): ?EnrollmentLessonNote
	{
		$row = $this->db
			->where('enrollment_id', $enrollment_id)
			->where('lesson_id', $lesson_id)
			->get($this->table)
			->row_array();

		if (!$row) {
			return null;
		}

		return EnrollmentLessonNoteMapper::to_entity(new EnrollmentLessonNoteDatabase($row));
	}

	/**
	 * {@inheritDoc}
	 */
	public function save(EnrollmentLessonNote $note): EnrollmentLessonNote
	{
		if ($note->get_id() === null) {
			$data = EnrollmentLessonNoteMapper::to_database_create($note);
			$this->insert($data);
		} else {
			$data = EnrollmentLessonNoteMapper::to_database_update($note);
			$this->update($data, ['id' => $note->get_id()]);
		}

		return $this->find_by_enrollment_and_lesson(
			$note->get_enrollment_id(),
			$note->get_lesson_id()
		) ?? $note;
	}
}
