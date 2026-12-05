<?php

namespace tests\feature\webhooks\payments;

use app\usecases\sales\jobs\ProcessPaymentWebhookJob;
use tests\feature\FeatureTestCase;

/**
 * Feature tests for payment gateway webhook endpoint.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class HandleFeatureTest extends FeatureTestCase
{
	/**
	 * Test that webhook without valid signature returns 401 Unauthorized.
	 *
	 * @return void
	 */
	public function test_invalid_webhook_signature_returns_401(): void
	{
		$response = $this->post('webhooks/pagamento/asaas', []);

		$response->assertStatus(401);
	}

	/**
	 * Test valid webhook persists PaymentWebhookEvent as received and enqueues ProcessPaymentWebhookJob.
	 *
	 * @return void
	 */
	public function test_valid_webhook_persists_event_and_enqueues_job(): void
	{
		$secret = 'feature-test-webhook-secret';
		$this->seedAsaasCredential($secret);

		$response = $this->withHeader('asaas-access-token', $secret)->post('webhooks/pagamento/asaas', [
			'id' => 'evt_feature_queue_001',
			'event' => 'PAYMENT_RECEIVED',
			'payment' => [
				'id' => 'pay_feature_001',
			],
		]);

		$response->assertOk();
		$response->assertJson([
			'status' => 'queued',
			'event_id' => 'evt_feature_queue_001',
		]);

		$this->seeInDatabase('payment_webhook_events', [
			'provider_slug' => 'asaas',
			'event_id' => 'evt_feature_queue_001',
			'processing_status' => 'received',
		]);

		$event_id = (int) $this->grabFromDatabase('payment_webhook_events', 'id', [
			'provider_slug' => 'asaas',
			'event_id' => 'evt_feature_queue_001',
		]);

		$this->seeInDatabase('jobs', [
			'queue' => 'default',
			'job_class' => ProcessPaymentWebhookJob::class,
			'attempts' => 0,
		]);

		$job_payload = (string) $this->grabFromDatabase('jobs', 'payload', [
			'queue' => 'default',
			'job_class' => ProcessPaymentWebhookJob::class,
		]);
		$decoded_payload = json_decode($job_payload, true);
		$this->assertIsArray($decoded_payload);
		$this->assertSame($event_id, $decoded_payload['webhook_event_id'] ?? null);
	}

	/**
	 * Test already processed webhook returns already_processed without enqueuing a duplicate job.
	 *
	 * @return void
	 */
	public function test_already_processed_webhook_returns_already_processed_without_queuing(): void
	{
		$secret = 'feature-test-webhook-secret';
		$this->seedAsaasCredential($secret);

		$this->haveInDatabase('payment_webhook_events', [
			'provider_slug' => 'asaas',
			'event_id' => 'evt_feature_done_002',
			'event_type' => 'PAYMENT_RECEIVED',
			'payload' => json_encode(['id' => 'evt_feature_done_002']),
			'processing_status' => 'processed',
			'processed_at' => date('Y-m-d H:i:s'),
		]);

		$response = $this->withHeader('asaas-access-token', $secret)->post('webhooks/pagamento/asaas', [
			'id' => 'evt_feature_done_002',
			'event' => 'PAYMENT_RECEIVED',
		]);

		$response->assertOk();
		$response->assertJson([
			'status' => 'already_processed',
			'event_id' => 'evt_feature_done_002',
		]);

		$this->dontSeeInDatabase('jobs', [
			'job_class' => ProcessPaymentWebhookJob::class,
		]);
	}

	/**
	 * Ensure Asaas provider and an active credential with encrypted webhook secret exist for the test.
	 *
	 * @param string $webhook_secret Plaintext webhook token
	 * @return void
	 */
	private function seedAsaasCredential(string $webhook_secret): void
	{
		$provider = $this->db->where('slug', 'asaas')->get('payment_providers')->row_array();
		if (!$provider) {
			$provider_id = $this->haveInDatabase('payment_providers', [
				'name' => 'Asaas',
				'slug' => 'asaas',
				'supported_methods' => json_encode(['pix', 'boleto', 'credit_card']),
				'is_active' => 1,
			]);
		} else {
			$provider_id = (int) $provider['id'];
		}

		$encryption = new \Credential_encryption_library();

		$this->haveInDatabase('payment_credentials', [
			'provider_id' => $provider_id,
			'name' => 'Asaas Test Webhook Credential',
			'environment' => 'sandbox',
			'api_key_encrypted' => $encryption->encrypt('asaas-test-api-key'),
			'webhook_secret_encrypted' => $encryption->encrypt($webhook_secret),
			'is_active' => 1,
		]);
	}
}
