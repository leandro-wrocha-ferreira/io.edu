<?php

namespace app\infrastructure\payment;

use app\domain\exceptions\ConflictException;
use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\finance\CredentialEncryptionInterface;
use app\domain\finance\PaymentAccount;
use app\domain\finance\PaymentCredential;
use app\domain\finance\PaymentProvider;
use app\domain\sales\ports\PaymentGatewayPortInterface;
use DateTimeImmutable;
use ProvidersSdk\Contracts\PaymentGatewayInterface;
use ProvidersSdk\Contracts\SubscriptionGatewayInterface;
use ProvidersSdk\Domain\Common\Money;
use ProvidersSdk\Domain\Customer\Address;
use ProvidersSdk\Domain\Enum\BillingInterval;
use ProvidersSdk\Domain\Enum\Environment;
use ProvidersSdk\Domain\Enum\PaymentMethod;
use ProvidersSdk\Domain\Exception\AuthenticationException;
use ProvidersSdk\Domain\Exception\HttpTransportException;
use ProvidersSdk\Domain\Exception\ProviderException;
use ProvidersSdk\Domain\Exception\ResourceNotFoundException;
use ProvidersSdk\Domain\Exception\ValidationException as SdkValidationException;
use ProvidersSdk\Domain\Order\Charge;
use ProvidersSdk\Domain\Order\Order;
use ProvidersSdk\Domain\Order\OrderItem;
use ProvidersSdk\Domain\Subscription\Cycle;
use ProvidersSdk\Domain\Subscription\Subscription;
use ProvidersSdk\DTO\Input\CardHolderInput;
use ProvidersSdk\DTO\Input\CardInput;
use ProvidersSdk\DTO\Input\CreateOrderInput;
use ProvidersSdk\DTO\Input\CreateSubscriptionInput;
use ProvidersSdk\DTO\Input\CustomerInput;
use ProvidersSdk\DTO\Input\PaymentMethodInput;
use ProvidersSdk\Providers\Asaas\AsaasConfig;
use ProvidersSdk\Providers\Asaas\AsaasProvider;
use Psr\Log\LoggerInterface;

/**
 * Infrastructure adapter bridging PaymentGatewayPortInterface to providers-sdk/providers-sdk.
 */
final class ProvidersSdkGatewayAdapter implements PaymentGatewayPortInterface
{
	private CredentialEncryptionInterface $encryption;
	private ?LoggerInterface $logger;

	/**
	 * Constructor.
	 *
	 * @param CredentialEncryptionInterface $encryption Credential encryption service
	 * @param LoggerInterface|null $logger Optional PSR-3 logger
	 */
	public function __construct(
		CredentialEncryptionInterface $encryption,
		?LoggerInterface $logger = null
	)
	{
		$this->encryption = $encryption;
		$this->logger = $logger;
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_one_off_order(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		array $payload
	): array
	{
		$gateway = $this->resolve_gateway($provider, $account, $credential);

		try {
			$amount_in_cents = (int) $payload['amount_in_cents'];
			$customer_input = $this->build_customer_input($payload['customer']);
			$payment_input = $this->build_payment_method_input($payload);

			$sdk_items = [];
			if (!empty($payload['items']) && is_array($payload['items'])) {
				foreach ($payload['items'] as $item_data) {
					$sdk_items[] = new OrderItem(
						description: (string) ($item_data['description'] ?? 'Curso Online'),
						quantity: (int) ($item_data['quantity'] ?? 1),
						unitAmount: Money::brl((int) ($item_data['amount_in_cents'] ?? $amount_in_cents))
					);
				}
			}

			if (empty($sdk_items)) {
				$sdk_items[] = new OrderItem(
					description: (string) ($payload['description'] ?? 'Curso Online'),
					quantity: 1,
					unitAmount: Money::brl($amount_in_cents)
				);
			}

			$input = new CreateOrderInput(
				customer: $customer_input,
				amount: Money::brl($amount_in_cents),
				payment: $payment_input,
				referenceId: (string) $payload['reference_id'],
				description: (string) ($payload['description'] ?? ''),
				items: $sdk_items
			);

			$order = $gateway->createOrder($input);

			return $this->normalize_order($order);
		} catch (\Throwable $throwable) {
			$this->rethrow_mapped_exception($throwable);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_subscription(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		array $payload
	): array
	{
		$gateway = $this->resolve_gateway($provider, $account, $credential);
		if (!$gateway instanceof SubscriptionGatewayInterface) {
			throw new ValidationException("Payment gateway rejected the transaction");
		}

		try {
			$amount_in_cents = (int) $payload['amount_in_cents'];
			$customer_input = $this->build_customer_input($payload['customer']);
			$payment_input = $this->build_payment_method_input($payload);
			$interval = $this->map_billing_interval((string) $payload['interval']);

			$input = new CreateSubscriptionInput(
				customer: $customer_input,
				amount: Money::brl($amount_in_cents),
				interval: $interval,
				payment: $payment_input,
				referenceId: (string) $payload['reference_id'],
				description: (string) ($payload['description'] ?? ''),
				maxCycles: isset($payload['max_cycles']) && $payload['max_cycles'] !== null ? (int) $payload['max_cycles'] : null
			);

			$subscription = $gateway->createSubscription($input);

			return $this->normalize_subscription($subscription);
		} catch (\Throwable $throwable) {
			$this->rethrow_mapped_exception($throwable);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function fetch_charge(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_charge_id
	): array
	{
		$gateway = $this->resolve_gateway($provider, $account, $credential);

		try {
			$charge = $gateway->getCharge($provider_charge_id);

			return $this->normalize_charge($charge);
		} catch (\Throwable $throwable) {
			$this->rethrow_mapped_exception($throwable);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function fetch_subscription(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_subscription_id
	): array
	{
		$gateway = $this->resolve_gateway($provider, $account, $credential);
		if (!$gateway instanceof SubscriptionGatewayInterface) {
			throw new ValidationException("Payment gateway rejected the transaction");
		}

		try {
			$subscription = $gateway->getSubscription($provider_subscription_id);

			return $this->normalize_subscription($subscription);
		} catch (\Throwable $throwable) {
			$this->rethrow_mapped_exception($throwable);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function fetch_order(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential,
		string $provider_order_id
	): array
	{
		$gateway = $this->resolve_gateway($provider, $account, $credential);

		try {
			$order = $gateway->getOrder($provider_order_id);

			return $this->normalize_order($order);
		} catch (\Throwable $throwable) {
			$this->rethrow_mapped_exception($throwable);
		}
	}

	/**
	 * Instantiate the appropriate providers-sdk gateway implementation.
	 *
	 * @param PaymentProvider $provider Payment provider
	 * @param PaymentAccount $account Payment account
	 * @param PaymentCredential $credential Payment credential
	 * @return PaymentGatewayInterface
	 * @throws ValidationException When provider slug is unsupported
	 */
	private function resolve_gateway(
		PaymentProvider $provider,
		PaymentAccount $account,
		PaymentCredential $credential
	): PaymentGatewayInterface
	{
		$api_key = $this->encryption->decrypt((string) $credential->get_api_key());
		$environment = Environment::from($account->get_environment());

		if ($provider->get_slug() === 'asaas') {
			return new AsaasProvider(
				config: new AsaasConfig(
					apiKey: $api_key,
					environment: $environment,
					timeoutSeconds: 30
				),
				logger: $this->logger
			);
		}

		throw new ValidationException("Payment gateway rejected the transaction");
	}

	/**
	 * Build CustomerInput DTO from normalized array.
	 *
	 * @param array<string, mixed> $customer Customer payload
	 * @return CustomerInput
	 */
	private function build_customer_input(array $customer): CustomerInput
	{
		$address = null;
		if (!empty($customer['postal_code']) && !empty($customer['street']) && !empty($customer['address_number'])) {
			$address = new Address(
				street: (string) $customer['street'],
				number: (string) $customer['address_number'],
				postalCode: (string) $customer['postal_code'],
				complement: !empty($customer['address_complement']) ? (string) $customer['address_complement'] : null,
				neighborhood: !empty($customer['neighborhood']) ? (string) $customer['neighborhood'] : null
			);
		}

		return new CustomerInput(
			name: (string) $customer['name'],
			document: (string) $customer['document'],
			email: (string) $customer['email'],
			mobilePhone: !empty($customer['mobile_phone']) ? (string) $customer['mobile_phone'] : null,
			address: $address,
			referenceId: isset($customer['reference_id']) ? (string) $customer['reference_id'] : null,
			providerCustomerId: !empty($customer['provider_customer_id']) ? (string) $customer['provider_customer_id'] : null
		);
	}

	/**
	 * Build PaymentMethodInput DTO from normalized checkout payload.
	 *
	 * @param array<string, mixed> $payload Checkout payload
	 * @return PaymentMethodInput
	 */
	private function build_payment_method_input(array $payload): PaymentMethodInput
	{
		$method = PaymentMethod::from((string) $payload['payment_method']);
		$due_date = $method === PaymentMethod::CREDIT_CARD
			? new DateTimeImmutable('today')
			: new DateTimeImmutable('+3 days');

		$card_input = null;
		if ($method === PaymentMethod::CREDIT_CARD) {
			$card = $payload['card'] ?? [];
			$customer = $payload['customer'];
			$holder_info = new CardHolderInput(
				name: (string) ($card['holder_name'] ?? $customer['name']),
				email: (string) $customer['email'],
				document: (string) $customer['document'],
				postalCode: (string) $customer['postal_code'],
				addressNumber: (string) $customer['address_number'],
				phone: (string) $customer['mobile_phone'],
				addressComplement: !empty($customer['address_complement']) ? (string) $customer['address_complement'] : null,
				mobilePhone: (string) $customer['mobile_phone']
			);

			$card_input = new CardInput(
				holderName: (string) $card['holder_name'],
				number: (string) $card['number'],
				expiryMonth: (string) $card['expiry_month'],
				expiryYear: (string) $card['expiry_year'],
				cvv: (string) $card['cvv'],
				holderInfo: $holder_info,
				remoteIp: !empty($payload['remote_ip']) ? (string) $payload['remote_ip'] : null
			);
		}

		return new PaymentMethodInput(
			method: $method,
			dueDate: $due_date,
			installments: (int) ($payload['installments'] ?? 1),
			card: $card_input,
			remoteIp: !empty($payload['remote_ip']) ? (string) $payload['remote_ip'] : null
		);
	}

	/**
	 * Map io.edu subscription interval string to providers-sdk BillingInterval.
	 *
	 * @param string $interval Internal interval string
	 * @return BillingInterval
	 */
	private function map_billing_interval(string $interval): BillingInterval
	{
		return match (strtolower(trim($interval))) {
			'weekly' => BillingInterval::WEEKLY,
			'biweekly' => BillingInterval::BIWEEKLY,
			'monthly' => BillingInterval::MONTHLY,
			'bimonthly' => BillingInterval::BIMONTHLY,
			'quarterly' => BillingInterval::QUARTERLY,
			'semiannual', 'semiannually' => BillingInterval::SEMIANNUALLY,
			'yearly' => BillingInterval::YEARLY,
			default => throw new ValidationException("Payment gateway rejected the transaction"),
		};
	}

	/**
	 * Normalize SDK Order object into plain array for domain/usecase consumption.
	 *
	 * @param Order $order SDK Order
	 * @return array<string, mixed>
	 */
	private function normalize_order(Order $order): array
	{
		$charges = [];
		foreach ($order->charges as $charge) {
			$charges[] = $this->normalize_charge($charge);
		}

		return [
			'provider_order_id' => $order->id,
			'provider_customer_id' => $order->customer->id,
			'status' => $order->status->value,
			'amount_in_cents' => $order->amount->amount,
			'charges' => $charges,
		];
	}

	/**
	 * Normalize SDK Subscription object into plain array.
	 *
	 * @param Subscription $subscription SDK Subscription
	 * @return array<string, mixed>
	 */
	private function normalize_subscription(Subscription $subscription): array
	{
		$cycles = [];
		$charges = [];

		foreach ($subscription->cycles as $cycle) {
			$cycles[] = $this->normalize_cycle($cycle);
			foreach ($cycle->charges as $charge) {
				$charges[] = $this->normalize_charge($charge);
			}
		}

		return [
			'provider_subscription_id' => $subscription->id,
			'provider_customer_id' => $subscription->customer->id,
			'status' => $subscription->status->value,
			'next_due_date' => $subscription->nextDueDate?->format('Y-m-d H:i:s'),
			'end_date' => $subscription->endDate?->format('Y-m-d H:i:s'),
			'cycles' => $cycles,
			'charges' => $charges,
		];
	}

	/**
	 * Normalize SDK Cycle object into plain array.
	 *
	 * @param Cycle $cycle SDK Cycle
	 * @return array<string, mixed>
	 */
	private function normalize_cycle(Cycle $cycle): array
	{
		return [
			'provider_cycle_id' => $cycle->id,
			'sequence' => $cycle->sequence,
			'starts_at' => $cycle->startsAt->format('Y-m-d H:i:s'),
			'ends_at' => $cycle->endsAt->format('Y-m-d H:i:s'),
			'status' => $cycle->status->value,
			'amount_in_cents' => $cycle->amount->amount,
			'currency' => $cycle->amount->currency->value,
		];
	}

	/**
	 * Normalize SDK Charge object into plain array.
	 *
	 * @param Charge $charge SDK Charge
	 * @return array<string, mixed>
	 */
	private function normalize_charge(Charge $charge): array
	{
		return [
			'provider_charge_id' => $charge->id,
			'provider_order_id' => $charge->orderId,
			'provider_subscription_id' => $charge->subscriptionId,
			'provider_cycle_id' => $charge->cycleId,
			'reference_id' => $charge->referenceId,
			'payment_method' => $charge->method->value,
			'status' => $charge->status->value,
			'amount_in_cents' => $charge->amount->amount,
			'paid_amount_in_cents' => $charge->paidAmount?->amount,
			'refunded_amount_in_cents' => $charge->refundedAmount?->amount,
			'currency' => $charge->amount->currency->value,
			'installment_number' => $charge->installmentNumber,
			'due_date' => $charge->dueDate?->format('Y-m-d H:i:s'),
			'paid_at' => $charge->paidAt?->format('Y-m-d H:i:s'),
			'refunded_at' => $charge->refundedAt?->format('Y-m-d H:i:s'),
			'pix_copy_paste' => $charge->pix?->copyPaste,
			'pix_qr_code_base64' => $charge->pix?->qrCodeBase64,
			'pix_expires_at' => $charge->pix?->expiresAt?->format('Y-m-d H:i:s'),
			'boleto_digitable_line' => $charge->boleto?->digitableLine,
			'boleto_barcode' => $charge->boleto?->barcode,
			'boleto_pdf_url' => $charge->boleto?->pdfUrl,
			'boleto_our_number' => $charge->boleto?->ourNumber,
			'card_brand' => $charge->card?->brand,
			'card_last_four' => $charge->card?->lastFourDigits,
			'card_token' => $charge->card?->token,
			'payment_url' => $charge->paymentUrl,
			'receipt_url' => $charge->receiptUrl,
		];
	}

	/**
	 * Convert providers-sdk exceptions into io.edu semantic domain exceptions.
	 *
	 * @param \Throwable $throwable Caught SDK exception
	 * @return never
	 * @throws ValidationException
	 * @throws NotFoundException
	 * @throws ConflictException
	 */
	private function rethrow_mapped_exception(\Throwable $throwable): never
	{
		if ($throwable instanceof SdkValidationException) {
			throw new ValidationException("Payment gateway rejected the transaction", [], $throwable);
		}

		if ($throwable instanceof ResourceNotFoundException) {
			throw new NotFoundException("Order not found", [], $throwable);
		}

		if (
			$throwable instanceof AuthenticationException
			|| $throwable instanceof HttpTransportException
			|| $throwable instanceof ProviderException
		) {
			throw new ConflictException("Payment gateway communication failed", [], $throwable);
		}

		throw new ConflictException("Payment gateway communication failed", [], $throwable);
	}
}
