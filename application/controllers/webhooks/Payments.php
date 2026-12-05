<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use app\factories\LibraryFactory;
use app\factories\ModelFactory;
use app\infrastructure\queue\MysqlQueueAdapter;
use app\usecases\sales\ReceivePaymentWebhookUseCase;

/**
 * Payments Webhook Controller
 *
 * Public endpoint receiving payment gateway callbacks (e.g. Asaas).
 */
class Payments extends MY_Controller
{
	/**
	 * Constructor.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Webhooks always respond with JSON status codes.
	 *
	 * @return bool
	 */
	protected function wants_json(): bool
	{
		return true;
	}

	/**
	 * Handle incoming webhook callback for a given provider slug.
	 *
	 * Authenticates signature, persists webhook event, and enqueues asynchronous processing.
	 *
	 * @param string $provider_slug Provider slug (e.g. 'asaas')
	 * @return void
	 */
	public function handle(string $provider_slug)
	{
		$payload = $this->get_input();
		if (!is_array($payload)) {
			$payload = [];
		}

		$signature_token = (string) ($this->input->get_request_header('asaas-access-token') ?? '');
		if ($signature_token === '') {
			$signature_token = (string) ($this->input->get_request_header('X-Webhook-Token') ?? '');
		}

		$encryption = LibraryFactory::make('credential_encryption_library');
		$job_model = ModelFactory::make('job_model');

		$use_case = new ReceivePaymentWebhookUseCase(
			ModelFactory::make('transaction_model'),
			ModelFactory::make('payment_webhook_event_model'),
			ModelFactory::make('payment_credential_model'),
			ModelFactory::make('payment_provider_model'),
			ModelFactory::make('charge_model'),
			$encryption,
			new MysqlQueueAdapter($job_model)
		);

		$result = $use_case->execute($provider_slug, $signature_token, $payload);

		json_response($result, 200);
	}
}
