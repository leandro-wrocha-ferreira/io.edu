<?php

namespace app\usecases\certificate;

use app\domain\certificate\Certificate;
use app\domain\certificate\repositories\CertificateRepositoryInterface;
use app\domain\certificate\value_objects\ValidationCode;
use app\domain\course\repositories\CourseLessonRepositoryInterface;
use app\domain\course\repositories\CourseModuleRepositoryInterface;
use app\domain\course\repositories\CourseRepositoryInterface;
use app\domain\enrollment\Enrollment;
use app\domain\enrollment\repositories\EnrollmentLessonProgressRepositoryInterface;
use app\domain\enrollment\repositories\EnrollmentRepositoryInterface;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\exceptions\ConflictException;
use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\NotFoundException;
use app\domain\identity\repositories\UserRepositoryInterface;
use app\domain\sales\Charge;
use app\domain\sales\repositories\ChargeRepositoryInterface;
use app\domain\sales\repositories\OrderRepositoryInterface;
use app\domain\sales\repositories\SubscriptionRepositoryInterface;
use app\domain\sales\value_objects\ChargeStatus;
use app\domain\sales\value_objects\OrderStatus;
use app\domain\sales\value_objects\SubscriptionStatus;
use DateTime;

/**
 * Use case for validating eligibility and issuing an immutable course completion Certificate.
 */
class IssueCourseCertificateUseCase
{
	private CertificateRepositoryInterface $certificate_repository;
	private EnrollmentRepositoryInterface $enrollment_repository;
	private CourseRepositoryInterface $course_repository;
	private CourseModuleRepositoryInterface $module_repository;
	private CourseLessonRepositoryInterface $lesson_repository;
	private EnrollmentLessonProgressRepositoryInterface $progress_repository;
	private UserRepositoryInterface $user_repository;
	private OrderRepositoryInterface $order_repository;
	private ChargeRepositoryInterface $charge_repository;
	private SubscriptionRepositoryInterface $subscription_repository;

	/**
	 * Constructor.
	 *
	 * @param CertificateRepositoryInterface $certificate_repository Certificate repository
	 * @param EnrollmentRepositoryInterface $enrollment_repository Enrollment repository
	 * @param CourseRepositoryInterface $course_repository Course repository
	 * @param CourseModuleRepositoryInterface $module_repository Course module repository
	 * @param CourseLessonRepositoryInterface $lesson_repository Course lesson repository
	 * @param EnrollmentLessonProgressRepositoryInterface $progress_repository Lesson progress repository
	 * @param UserRepositoryInterface $user_repository User repository
	 * @param OrderRepositoryInterface $order_repository Order repository
	 * @param ChargeRepositoryInterface $charge_repository Charge repository
	 * @param SubscriptionRepositoryInterface $subscription_repository Subscription repository
	 */
	public function __construct(
		CertificateRepositoryInterface $certificate_repository,
		EnrollmentRepositoryInterface $enrollment_repository,
		CourseRepositoryInterface $course_repository,
		CourseModuleRepositoryInterface $module_repository,
		CourseLessonRepositoryInterface $lesson_repository,
		EnrollmentLessonProgressRepositoryInterface $progress_repository,
		UserRepositoryInterface $user_repository,
		OrderRepositoryInterface $order_repository,
		ChargeRepositoryInterface $charge_repository,
		SubscriptionRepositoryInterface $subscription_repository
	)
	{
		$this->certificate_repository = $certificate_repository;
		$this->enrollment_repository = $enrollment_repository;
		$this->course_repository = $course_repository;
		$this->module_repository = $module_repository;
		$this->lesson_repository = $lesson_repository;
		$this->progress_repository = $progress_repository;
		$this->user_repository = $user_repository;
		$this->order_repository = $order_repository;
		$this->charge_repository = $charge_repository;
		$this->subscription_repository = $subscription_repository;
	}

	/**
	 * Validate course, completion, and financial regularity, then issue (or return existing) Certificate.
	 *
	 * @param int $user_id Student user ID
	 * @param int $course_id Course ID
	 * @param string $institution_name Institution name snapshot
	 * @return Certificate
	 * @throws NotFoundException When course or user is not found
	 * @throws ForbiddenException When certificate is disabled, enrollment inactive, or payment irregular
	 * @throws ConflictException When course has not reached 100% completion
	 */
	public function execute(int $user_id, int $course_id, string $institution_name = 'io.edu'): Certificate
	{
		$existing_certificate = $this->certificate_repository->find_by_user_and_course($user_id, $course_id);
		if ($existing_certificate !== null) {
			return $existing_certificate;
		}

		$course = $this->course_repository->find_by_id($course_id);
		if ($course === null) {
			throw new NotFoundException("Course not found");
		}

		if (!$course->is_certificate_enabled()) {
			throw new ForbiddenException("Certificates are not enabled for this course");
		}

		$enrollment = $this->enrollment_repository->find_active_or_pending_by_user_and_course($user_id, $course_id);
		if ($enrollment === null || !$enrollment->is_currently_active()) {
			throw new ForbiddenException("You do not have an active enrollment for this course");
		}

		$enrollment_id = (int) $enrollment->get_id();
		$existing_by_enrollment = $this->certificate_repository->find_by_enrollment_id($enrollment_id);
		if ($existing_by_enrollment !== null) {
			return $existing_by_enrollment;
		}

		$completion = CourseCompletionCalculator::calculate(
			$course_id,
			$enrollment_id,
			$this->module_repository,
			$this->lesson_repository,
			$this->progress_repository
		);

		if (!$completion['is_completed']) {
			throw new ConflictException("Course must be 100% completed to issue a certificate");
		}

		$this->assert_financial_eligibility($enrollment);

		$user = $this->user_repository->find_by_id($user_id);
		if ($user === null) {
			throw new NotFoundException("User not found");
		}

		$clean_institution = trim($institution_name);
		if ($clean_institution === '') {
			$clean_institution = 'io.edu';
		}

		$validation_code = $this->generate_unique_validation_code();
		$completed_at = $completion['completed_at'] ?? new DateTime();

		$certificate = Certificate::create(
			$user_id,
			$course_id,
			$enrollment_id,
			$validation_code,
			$user->get_name(),
			$course->get_title(),
			$course->get_workload_in_hours(),
			$clean_institution,
			$completed_at,
			new DateTime()
		);

		return $this->certificate_repository->save($certificate);
	}

	/**
	 * Verify that an enrollment has no pending, overdue, failed, refunded, or chargeback payments.
	 *
	 * @param Enrollment $enrollment Active student enrollment
	 * @return void
	 * @throws ForbiddenException When payment status blocks certificate issuance
	 */
	private function assert_financial_eligibility(Enrollment $enrollment): void
	{
		$origin = (string) $enrollment->get_origin();
		$order_id = $enrollment->get_order_id();
		$subscription_id = $enrollment->get_subscription_id();

		if (
			in_array($origin, [EnrollmentOrigin::FREE, EnrollmentOrigin::MANUAL], true)
			&& $order_id === null
			&& $subscription_id === null
		) {
			return;
		}

		if ($order_id === null && $subscription_id === null) {
			throw new ForbiddenException("Payment pending or irregular: certificate cannot be issued");
		}

		if ($order_id !== null) {
			$this->assert_order_and_charges_regular($order_id);
		}

		if ($subscription_id !== null) {
			$subscription = $this->subscription_repository->find_by_id($subscription_id);
			if ($subscription === null || (string) $subscription->get_status() === SubscriptionStatus::PENDING) {
				throw new ForbiddenException("Payment pending or irregular: certificate cannot be issued");
			}

			if ($order_id === null && $subscription->get_order_id() > 0) {
				$this->assert_order_and_charges_regular($subscription->get_order_id());
			}

			$subscription_charges = $this->charge_repository->find_all_by_subscription_id($subscription_id);
			$this->assert_charges_regular($subscription_charges);
		}
	}

	/**
	 * Validate order payment status and all charges linked to the order.
	 *
	 * @param int $order_id Order ID
	 * @return void
	 * @throws ForbiddenException When order or its charges are irregular
	 */
	private function assert_order_and_charges_regular(int $order_id): void
	{
		$order = $this->order_repository->find_by_id($order_id);
		if ($order === null) {
			throw new ForbiddenException("Payment pending or irregular: certificate cannot be issued");
		}

		$order_status = (string) $order->get_status();
		if (!in_array($order_status, [OrderStatus::PAID, OrderStatus::PARTIALLY_PAID], true)) {
			throw new ForbiddenException("Payment pending or irregular: certificate cannot be issued");
		}

		$order_charges = $this->charge_repository->find_all_by_order_id($order_id);
		$this->assert_charges_regular($order_charges);
	}

	/**
	 * Verify that no charge is refunded, chargeback, unsettled overdue/failed/canceled, or past-due pending.
	 *
	 * @param array<Charge> $charges Charges linked to an order or subscription
	 * @return void
	 * @throws ForbiddenException When any charge indicates delinquency, failure, or refund
	 */
	private function assert_charges_regular(array $charges): void
	{
		if (empty($charges)) {
			return;
		}

		$paid_cycle_ids = [];
		$paid_installments = [];
		foreach ($charges as $charge) {
			if (!$charge->get_status()->is_paid()) {
				continue;
			}
			if ($charge->get_subscription_cycle_id() !== null) {
				$paid_cycle_ids[$charge->get_subscription_cycle_id()] = true;
			}
			if ($charge->get_installment_number() !== null) {
				$paid_installments[$charge->get_installment_number()] = true;
			}
		}

		$today_date = (new DateTime())->format('Y-m-d');

		foreach ($charges as $charge) {
			$status = $charge->get_status();

			if ($status->is_refunded_or_chargeback()) {
				throw new ForbiddenException("Payment pending or irregular: certificate cannot be issued");
			}

			if ($status->is_overdue_or_failed()) {
				$cycle_id = $charge->get_subscription_cycle_id();
				$installment = $charge->get_installment_number();

				$settled_later = ($cycle_id !== null && isset($paid_cycle_ids[$cycle_id]))
					|| ($cycle_id === null && $installment !== null && isset($paid_installments[$installment]));

				if (!$settled_later) {
					throw new ForbiddenException("Payment pending or irregular: certificate cannot be issued");
				}
				continue;
			}

			if ((string) $status === ChargeStatus::PENDING) {
				$due_date = $charge->get_due_date();
				if ($due_date !== null && $due_date->format('Y-m-d') < $today_date) {
					throw new ForbiddenException("Payment pending or irregular: certificate cannot be issued");
				}
			}
		}
	}

	/**
	 * Generate a unique validation code checking against existing records.
	 *
	 * @return ValidationCode
	 */
	private function generate_unique_validation_code(): ValidationCode
	{
		for ($attempt = 0; $attempt < 5; $attempt++) {
			$candidate = ValidationCode::generate();
			if ($this->certificate_repository->find_by_validation_code((string) $candidate) === null) {
				return $candidate;
			}
		}

		return ValidationCode::generate();
	}
}
