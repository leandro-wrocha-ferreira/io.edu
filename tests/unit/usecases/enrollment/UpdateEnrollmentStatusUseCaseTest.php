<?php

namespace tests\unit\usecases\enrollment;

use app\domain\enrollment\Enrollment;
use app\domain\enrollment\value_objects\EnrollmentOrigin;
use app\domain\enrollment\value_objects\EnrollmentStatus;
use app\domain\exceptions\ValidationException;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\repositories\MockEnrollmentRepository;

/**
 * Unit tests for UpdateEnrollmentStatusUseCase.
 */
class UpdateEnrollmentStatusUseCaseTest extends TestCase
{
	private MockEnrollmentRepository $enrollment_repository;
	private UpdateEnrollmentStatusUseCase $use_case;

	protected function setUp(): void
	{
		$this->enrollment_repository = new MockEnrollmentRepository();
		$this->use_case = new UpdateEnrollmentStatusUseCase($this->enrollment_repository);
	}

	/**
	 * Test suspending and refunding an active enrollment.
	 *
	 * @return void
	 */
	public function test_suspend_and_refund_transitions(): void
	{
		$enrollment = Enrollment::create(1, 2, EnrollmentOrigin::subscription(), EnrollmentStatus::pending_payment());
		$enrollment->activate();
		$saved = $this->enrollment_repository->save($enrollment);

		$suspended = $this->use_case->execute($saved->get_id(), 'suspend');
		$this->assertSame(EnrollmentStatus::SUSPENDED, (string) $suspended->get_status());

		$refunded = $this->use_case->execute($saved->get_id(), 'refund');
		$this->assertSame(EnrollmentStatus::REFUNDED, (string) $refunded->get_status());
	}

	/**
	 * Test invalid action throws ValidationException.
	 *
	 * @return void
	 */
	public function test_invalid_action_throws_validation_exception(): void
	{
		$saved = $this->enrollment_repository->save(Enrollment::create(1, 2, EnrollmentOrigin::free(), EnrollmentStatus::active()));

		$this->expectException(ValidationException::class);
		$this->use_case->execute($saved->get_id(), 'unknown_action');
	}
}
