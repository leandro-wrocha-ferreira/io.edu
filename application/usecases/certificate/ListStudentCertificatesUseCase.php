<?php

namespace app\usecases\certificate;

use app\domain\certificate\Certificate;
use app\domain\certificate\repositories\CertificateRepositoryInterface;
use app\domain\course\Course;
use app\domain\course\repositories\CourseLessonRepositoryInterface;
use app\domain\course\repositories\CourseModuleRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\repositories\EnrollmentLessonProgressRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use DateTime;

/**
 * Use case for listing a student's issued certificates and active courses eligible for issuance.
 */
class ListStudentCertificatesUseCase
{
	private CertificateRepositoryInterface $certificate_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;
	private CourseRepositoryInterface $course_repository;
	private CourseModuleRepositoryInterface $module_repository;
	private CourseLessonRepositoryInterface $lesson_repository;
	private EnrollmentLessonProgressRepositoryInterface $progress_repository;

	/**
	 * Constructor.
	 *
	 * @param CertificateRepositoryInterface $certificate_repository Certificate repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 * @param CourseRepositoryInterface $course_repository Course repository
	 * @param CourseModuleRepositoryInterface $module_repository Course module repository
	 * @param CourseLessonRepositoryInterface $lesson_repository Course lesson repository
	 * @param EnrollmentLessonProgressRepositoryInterface $progress_repository Lesson progress repository
	 */
	public function __construct(
		CertificateRepositoryInterface $certificate_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		CourseRepositoryInterface $course_repository,
		CourseModuleRepositoryInterface $module_repository,
		CourseLessonRepositoryInterface $lesson_repository,
		EnrollmentLessonProgressRepositoryInterface $progress_repository
	)
	{
		$this->certificate_repository = $certificate_repository;
		$this->enrollment_repository = $enrollment_repository;
		$this->course_repository = $course_repository;
		$this->module_repository = $module_repository;
		$this->lesson_repository = $lesson_repository;
		$this->progress_repository = $progress_repository;
	}

	/**
	 * List all issued certificates (unrestricted post-issuance) and eligible completed active enrollments.
	 *
	 * @param int $user_id Student user ID
	 * @return array{
	 *     issued_certificates: array<Certificate>,
	 *     eligible_courses: array<array{course: Course, enrollment: Enrollment, total_lessons: int, completed_lessons: int, completed_at: DateTime|null}>,
	 *     certificates_by_course: array<int, Certificate>,
	 *     eligible_course_ids: array<int, bool>
	 * }
	 */
	public function execute(int $user_id): array
	{
		$issued_certificates = $this->certificate_repository->find_all_by_user($user_id);

		$certificates_by_course = [];
		$issued_enrollment_ids = [];
		foreach ($issued_certificates as $certificate) {
			$certificates_by_course[$certificate->get_course_id()] = $certificate;
			$issued_enrollment_ids[$certificate->get_enrollment_id()] = true;
		}

		$enrollments = $this->enrollment_repository->find_all_by_user($user_id);
		$eligible_courses = [];
		$eligible_course_ids = [];

		foreach ($enrollments as $enrollment) {
			if (!$enrollment->is_currently_active()) {
				continue;
			}

			$enrollment_id = (int) $enrollment->get_id();
			$course_id = $enrollment->get_course_id();

			if (isset($certificates_by_course[$course_id]) || isset($issued_enrollment_ids[$enrollment_id])) {
				continue;
			}

			$course = $this->course_repository->find_by_id($course_id);
			if ($course === null || !$course->is_certificate_enabled()) {
				continue;
			}

			$completion = CourseCompletionCalculator::calculate(
				$course_id,
				$enrollment_id,
				$this->module_repository,
				$this->lesson_repository,
				$this->progress_repository
			);

			if (!$completion['is_completed']) {
				continue;
			}

			$eligible_courses[] = [
				'course' => $course,
				'enrollment' => $enrollment,
				'total_lessons' => $completion['total_lessons'],
				'completed_lessons' => $completion['completed_lessons'],
				'completed_at' => $completion['completed_at'],
			];
			$eligible_course_ids[$course_id] = true;
		}

		return [
			'issued_certificates' => $issued_certificates,
			'eligible_courses' => $eligible_courses,
			'certificates_by_course' => $certificates_by_course,
			'eligible_course_ids' => $eligible_course_ids,
		];
	}
}
