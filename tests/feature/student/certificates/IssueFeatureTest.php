<?php

namespace tests\feature\student\certificates;

use tests\feature\FeatureTestCase;

/**
 * Feature tests for student certificate issuance endpoint.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class IssueFeatureTest extends FeatureTestCase
{
	/**
	 * Test that unauthenticated guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('aluno/certificados/emitir/1');

		$response->assertRedirect('entrar');
	}

	/**
	 * Test student issues certificate for completed free course and persists immutable snapshots.
	 *
	 * @return void
	 */
	public function test_student_issues_certificate_successfully_via_post(): void
	{
		$fixture = $this->create_completed_course_fixture(true, 'free', true);

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->post('aluno/certificados/emitir/' . $fixture['course_id']);

		$response->assertRedirect('aluno/certificados');
		$response->assertSessionHas('success');

		$this->seeInDatabase('certificates', [
			'user_id' => $fixture['student_id'],
			'course_id' => $fixture['course_id'],
			'enrollment_id' => $fixture['enrollment_id'],
			'student_name_snapshot' => 'Aluno Concluinte',
			'course_title_snapshot' => 'Curso Certificável',
			'workload_hours_snapshot' => 40,
		]);
	}

	/**
	 * Test certificate issuance fails with 409 when course is incomplete.
	 *
	 * @return void
	 */
	public function test_cannot_issue_certificate_when_course_is_incomplete(): void
	{
		$fixture = $this->create_completed_course_fixture(true, 'free', false);

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/certificados/emitir/' . $fixture['course_id']);

		$response->assertStatus(409);
		$this->dontSeeInDatabase('certificates', [
			'user_id' => $fixture['student_id'],
			'course_id' => $fixture['course_id'],
		]);
	}

	/**
	 * Test certificate issuance fails with 403 when course has certificate disabled.
	 *
	 * @return void
	 */
	public function test_cannot_issue_certificate_when_disabled_for_course(): void
	{
		$fixture = $this->create_completed_course_fixture(false, 'free', true);

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/certificados/emitir/' . $fixture['course_id']);

		$response->assertStatus(403);
	}

	/**
	 * Test certificate issuance fails with 403 when linked order/charge is pending or irregular.
	 *
	 * @return void
	 */
	public function test_cannot_issue_certificate_when_payment_is_irregular(): void
	{
		$fixture = $this->create_completed_course_fixture(true, 'one_time', true, 'pending');

		$response = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/certificados/emitir/' . $fixture['course_id']);

		$response->assertStatus(403);
		$this->dontSeeInDatabase('certificates', [
			'user_id' => $fixture['student_id'],
			'course_id' => $fixture['course_id'],
		]);
	}

	/**
	 * Test re-issuing certificate for the same course is idempotent.
	 *
	 * @return void
	 */
	public function test_reissuing_certificate_is_idempotent(): void
	{
		$fixture = $this->create_completed_course_fixture(true, 'free', true);

		$first = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/certificados/emitir/' . $fixture['course_id']);
		$first->assertOk();
		$first_json = $first->decodeJson();

		$second = $this->actingAsStudent(['user_id' => $fixture['student_id']])
			->withHeader('X-App-Json', 'application/json')
			->post('aluno/certificados/emitir/' . $fixture['course_id']);
		$second->assertOk();
		$second_json = $second->decodeJson();

		$this->assertSame($first_json['data']['id'], $second_json['data']['id']);
		$this->assertSame($first_json['data']['validation_code'], $second_json['data']['validation_code']);
	}

	/**
	 * Create student, course, optional order, enrollment, and curriculum fixture.
	 *
	 * @param bool $certificate_enabled Certificate flag
	 * @param string $origin Enrollment origin
	 * @param bool $complete_all Whether to complete all lessons
	 * @param string $order_status Order status when paid origin
	 * @return array{student_id: int, course_id: int, enrollment_id: int}
	 */
	private function create_completed_course_fixture(
		bool $certificate_enabled,
		string $origin,
		bool $complete_all,
		string $order_status = 'paid'
	): array
	{
		$student_id = $this->haveInDatabase('users', [
			'name' => 'Aluno Concluinte',
			'email' => 'concluinte.' . uniqid() . '@ioedu.com.br',
			'password' => password_hash('Secret@123', PASSWORD_BCRYPT),
			'is_active' => 1,
		]);
		$category_id = $this->haveInDatabase('categories', [
			'name' => 'Cat Issue ' . uniqid(),
			'status' => 'active',
		]);
		$course_id = $this->haveInDatabase('courses', [
			'category_id' => $category_id,
			'title' => 'Curso Certificável',
			'status' => 'active',
			'workload_in_hours' => 40,
			'certificate_enabled' => $certificate_enabled ? 1 : 0,
			'access_period_type' => 'lifetime',
		]);

		$order_id = null;
		if ($origin !== 'free') {
			$product_id = $this->haveInDatabase('products', [
				'course_id' => $course_id,
				'is_free' => 0,
				'price_in_cents' => 15000,
				'currency' => 'BRL',
				'billing_model' => 'one_time',
				'max_installments' => 1,
				'payment_methods' => json_encode(['pix']),
			]);
			$order_id = $this->haveInDatabase('orders', [
				'reference_id' => 'ORD-' . uniqid(),
				'idempotency_key' => 'idem-' . uniqid(),
				'user_id' => $student_id,
				'course_id' => $course_id,
				'product_id' => $product_id,
				'billing_model' => 'one_time',
				'payment_method' => 'pix',
				'installments' => 1,
				'amount_in_cents' => 15000,
				'currency' => 'BRL',
				'status' => $order_status,
				'commercial_snapshot' => json_encode(['course_title' => 'Curso Certificável']),
			]);
		}

		$enrollment_id = $this->haveInDatabase('enrollments', [
			'user_id' => $student_id,
			'course_id' => $course_id,
			'order_id' => $order_id,
			'origin' => $origin,
			'status' => 'active',
		]);

		$module_id = $this->haveInDatabase('course_modules', [
			'course_id' => $course_id,
			'title' => 'Módulo 1',
			'sort_order' => 1,
			'status' => 'published',
		]);
		$lesson_one_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 1',
			'sort_order' => 1,
			'status' => 'published',
		]);
		$lesson_two_id = $this->haveInDatabase('course_lessons', [
			'module_id' => $module_id,
			'title' => 'Aula 2',
			'sort_order' => 2,
			'status' => 'published',
		]);

		$this->haveInDatabase('enrollment_lesson_progress', [
			'enrollment_id' => $enrollment_id,
			'lesson_id' => $lesson_one_id,
			'is_completed' => 1,
			'completed_at' => '2026-11-29 10:00:00',
		]);

		if ($complete_all) {
			$this->haveInDatabase('enrollment_lesson_progress', [
				'enrollment_id' => $enrollment_id,
				'lesson_id' => $lesson_two_id,
				'is_completed' => 1,
				'completed_at' => '2026-11-30 10:00:00',
			]);
		}

		return [
			'student_id' => $student_id,
			'course_id' => $course_id,
			'enrollment_id' => $enrollment_id,
		];
	}
}
