<?php

namespace tests\unit\usecases\certificate;

use app\domain\certificate\Certificate;
use app\domain\certificate\value_objects\ValidationCode;
use app\domain\course\constants\ContentStatus;
use app\domain\course\Course;
use app\domain\course\CourseLesson;
use app\domain\course\CourseModule;
use app\domain\course\value_objects\CourseStatus;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\EnrollmentLessonProgress;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\usecases\certificate\ListStudentCertificatesUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockCertificateRepository;
use tests\unit\mocks\repositories\MockCourseLessonRepository;
use tests\unit\mocks\repositories\MockCourseModuleRepository;
use tests\unit\mocks\repositories\MockCourseRepository;
use tests\unit\mocks\repositories\MockEnrollmentLessonProgressRepository;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for ListStudentCertificatesUseCase.
 */
class ListStudentCertificatesUseCaseTest extends TestCase
{
	private MockCertificateRepository $certificate_repository;
	private MockEnrollmentRepository $enrollment_repository;
	private MockCourseRepository $course_repository;
	private MockCourseModuleRepository $module_repository;
	private MockCourseLessonRepository $lesson_repository;
	private MockEnrollmentLessonProgressRepository $progress_repository;
	private ListStudentCertificatesUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->certificate_repository = new MockCertificateRepository();
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->course_repository = new MockCourseRepository();
		$this->module_repository = new MockCourseModuleRepository();
		$this->lesson_repository = new MockCourseLessonRepository();
		$this->progress_repository = new MockEnrollmentLessonProgressRepository();

		$this->use_case = new ListStudentCertificatesUseCase(
			$this->certificate_repository,
			$this->enrollment_repository,
			$this->course_repository,
			$this->module_repository,
			$this->lesson_repository,
			$this->progress_repository
		);
	}

	/**
	 * Test issued certificates remain listed even after enrollment is refunded/canceled alongside active eligible courses.
	 *
	 * @return void
	 */
	public function test_lists_issued_certificates_regardless_of_enrollment_status_and_eligible_courses(): void
	{
		$user_id = 10;

		$course_issued = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Já Certificado',
			status: CourseStatus::ARCHIVED,
			certificate_enabled: true
		));
		$enrollment_closed = Enrollment::create(
			$user_id,
			(int) $course_issued->get_id(),
			EnrollmentOrigin::one_time(),
			EnrollmentStatus::pending_payment(),
			null,
			50
		);
		$enrollment_closed->activate();
		$enrollment_closed->mark_refunded();
		$saved_closed = $this->enrollment_repository->save($enrollment_closed);

		$this->certificate_repository->save(Certificate::create(
			$user_id,
			(int) $course_issued->get_id(),
			(int) $saved_closed->get_id(),
			ValidationCode::generate(),
			'Aluno Exemplo',
			'Curso Já Certificado',
			30,
			'io.edu',
			new DateTime('2026-10-01 10:00:00')
		));

		$course_eligible = $this->course_repository->save(Course::create(
			category_id: 1,
			title: 'Curso Elegível 100%',
			status: CourseStatus::ACTIVE,
			certificate_enabled: true
		));
		$enrollment_eligible = Enrollment::create(
			$user_id,
			(int) $course_eligible->get_id(),
			EnrollmentOrigin::free(),
			EnrollmentStatus::pending_payment()
		);
		$enrollment_eligible->activate();
		$saved_eligible = $this->enrollment_repository->save($enrollment_eligible);

		$module = $this->module_repository->save(CourseModule::create((int) $course_eligible->get_id(), 'Mod 1', null, 1, ContentStatus::PUBLISHED));
		$lesson = $this->lesson_repository->save(CourseLesson::create((int) $module->get_id(), 'Aula 1', null, 1, ContentStatus::PUBLISHED));
		$progress = EnrollmentLessonProgress::create((int) $saved_eligible->get_id(), (int) $lesson->get_id());
		$progress->mark_completed();
		$this->progress_repository->save($progress);

		$result = $this->use_case->execute($user_id);

		$this->assertCount(1, $result['issued_certificates']);
		$this->assertSame('Curso Já Certificado', $result['issued_certificates'][0]->get_course_title_snapshot());
		$this->assertCount(1, $result['eligible_courses']);
		$this->assertSame((int) $course_eligible->get_id(), (int) $result['eligible_courses'][0]['course']->get_id());
		$this->assertArrayHasKey((int) $course_issued->get_id(), $result['certificates_by_course']);
		$this->assertArrayHasKey((int) $course_eligible->get_id(), $result['eligible_course_ids']);
	}
}
