<?php

namespace app\infrastructure\queue;

use app\domain\exceptions\NotFoundException;
use app\domain\exceptions\ValidationException;
use app\domain\queue\JobHandlerInterface;
use app\factories\LibraryFactory;
use app\factories\ModelFactory;
use app\infrastructure\logging\Ci3PsrLogger;
use app\infrastructure\mail\Ci3MailerAdapter;
use app\infrastructure\payment\ProvidersSdkGatewayAdapter;
use app\infrastructure\queue\jobs\SendTransactionalEmailJob;
use app\usecases\enrollment\ActivateEnrollmentUseCase;
use app\usecases\enrollment\UpdateEnrollmentStatusUseCase;
use app\usecases\notification\jobs\DispatchAnnouncementNotificationsJob;
use app\usecases\sales\jobs\ProcessPaymentWebhookJob;

/**
 * Container-backed job handler registry resolving dependencies via ModelFactory and LibraryFactory.
 */
class ContainerJobRegistry implements JobRegistryInterface
{
	/** @var array<string, callable(): JobHandlerInterface> */
	private array $resolvers = [];

	/**
	 * Constructor.
	 *
	 * @param array<string, callable(): JobHandlerInterface> $custom_resolvers Optional custom job handler factories
	 */
	public function __construct(array $custom_resolvers = [])
	{
		$this->register_default_handlers();

		foreach ($custom_resolvers as $job_class => $resolver) {
			$this->register($job_class, $resolver);
		}
	}

	/**
	 * Register a factory callable for a job class identifier.
	 *
	 * @param string $job_class Job class name or identifier
	 * @param callable $resolver Factory returning a JobHandlerInterface
	 * @return void
	 */
	public function register(string $job_class, callable $resolver): void
	{
		$this->resolvers[$job_class] = $resolver;
	}

	/**
	 * {@inheritDoc}
	 */
	public function has(string $job_class): bool
	{
		return isset($this->resolvers[$job_class]);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws NotFoundException When the job handler is not registered
	 * @throws ValidationException When the resolved handler does not implement JobHandlerInterface
	 */
	public function resolve(string $job_class): JobHandlerInterface
	{
		if (!$this->has($job_class)) {
			throw new NotFoundException("Job handler not registered: {$job_class}");
		}

		$handler = ($this->resolvers[$job_class])();
		if (!$handler instanceof JobHandlerInterface) {
			throw new ValidationException("Resolved handler for {$job_class} must implement JobHandlerInterface");
		}

		return $handler;
	}

	/**
	 * Register built-in application job handlers.
	 *
	 * @return void
	 */
	private function register_default_handlers(): void
	{
		$this->register(ProcessPaymentWebhookJob::class, function (): JobHandlerInterface {
			$encryption = LibraryFactory::make('credential_encryption_library');
			$enrollment_model = ModelFactory::make('enrollment_model');
			$course_model = ModelFactory::make('course_model');

			return new ProcessPaymentWebhookJob(
				ModelFactory::make('transaction_model'),
				ModelFactory::make('payment_webhook_event_model'),
				ModelFactory::make('payment_credential_model'),
				ModelFactory::make('payment_account_model'),
				ModelFactory::make('payment_provider_model'),
				ModelFactory::make('charge_model'),
				ModelFactory::make('order_model'),
				ModelFactory::make('subscription_model'),
				ModelFactory::make('subscription_cycle_model'),
				$enrollment_model,
				new ProvidersSdkGatewayAdapter($encryption, new Ci3PsrLogger()),
				new ActivateEnrollmentUseCase($enrollment_model, $course_model),
				new UpdateEnrollmentStatusUseCase($enrollment_model)
			);
		});

		$this->register(DispatchAnnouncementNotificationsJob::class, function (): JobHandlerInterface {
			return new DispatchAnnouncementNotificationsJob(
				ModelFactory::make('announcement_model'),
				new Ci3PsrLogger()
			);
		});

		$this->register(SendTransactionalEmailJob::class, function (): JobHandlerInterface {
			return new SendTransactionalEmailJob(
				new Ci3MailerAdapter(new Ci3PsrLogger())
			);
		});
	}
}
