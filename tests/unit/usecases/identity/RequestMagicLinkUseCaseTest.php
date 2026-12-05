<?php

namespace tests\unit\usecases\identity;

use app\domain\exceptions\ForbiddenException;
use app\domain\exceptions\ValidationException;
use app\domain\identity\AuthProviderSetting;
use app\domain\identity\constants\AuthProvider;
use app\domain\identity\MagicLinkToken;
use app\domain\identity\User;
use app\domain\identity\value_objects\Email;
use app\usecases\identity\RequestMagicLinkUseCase;
use DateTime;
use PHPUnit\Framework\TestCase;
use tests\unit\mocks\ports\MockEmailTemplateRenderer;
use tests\unit\mocks\ports\MockMailer;
use tests\unit\mocks\repositories\MockAuthProviderSettingRepository;
use tests\unit\mocks\repositories\MockMagicLinkTokenRepository;
use tests\unit\mocks\repositories\MockUserRepository;

/**
 * Test suite for RequestMagicLinkUseCase.
 */
class RequestMagicLinkUseCaseTest extends TestCase
{
	private MockAuthProviderSettingRepository $auth_provider_repository;
	private MockMagicLinkTokenRepository $magic_link_repository;
	private MockUserRepository $user_repository;
	private MockMailer $mailer;
	private MockEmailTemplateRenderer $template_renderer;
	private RequestMagicLinkUseCase $use_case;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void
	{
		parent::setUp();
		$this->auth_provider_repository = new MockAuthProviderSettingRepository();
		$this->magic_link_repository = new MockMagicLinkTokenRepository();
		$this->user_repository = new MockUserRepository();
		$this->mailer = new MockMailer();
		$this->template_renderer = new MockEmailTemplateRenderer();

		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::MAGIC_LINK,
			true,
			null,
			null,
			null,
			false,
			['ttl_minutes' => 15, 'allow_auto_register' => false]
		));

		$this->use_case = new RequestMagicLinkUseCase(
			$this->auth_provider_repository,
			$this->magic_link_repository,
			$this->user_repository,
			$this->mailer,
			$this->template_renderer
		);
	}

	/**
	 * Test requesting magic link when method is disabled throws ForbiddenException.
	 *
	 * @return void
	 */
	public function test_disabled_magic_link_throws_forbidden_exception(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(AuthProvider::MAGIC_LINK, false));

		$this->expectException(ForbiddenException::class);
		$this->expectExceptionMessage('Authentication method is disabled');

		$this->use_case->execute('student@example.com', 'http://localhost:8080/entrar/link-magico');
	}

	/**
	 * Test active user receives magic link email with SHA-256 token stored in repository.
	 *
	 * @return void
	 */
	public function test_active_user_receives_magic_link_email_and_stores_sha256_hash(): void
	{
		$user = $this->user_repository->save(User::create(
			'Maria Silva',
			new Email('maria@example.com'),
			null,
			null,
			true,
			null,
			null,
			null,
			'student',
			['student']
		));
		$this->user_repository->sync_user_roles((int) $user->get_id(), [2]);

		$this->use_case->execute(
			'maria@example.com',
			'http://localhost:8080/entrar/link-magico',
			'IO.EDU',
			'127.0.0.1',
			'PHPUnit'
		);

		$this->assertCount(1, $this->mailer->sent_messages);
		$this->assertCount(1, $this->template_renderer->rendered_calls);
		$this->assertSame('magic_link', $this->template_renderer->rendered_calls[0]['template']);

		$magic_url = (string) $this->template_renderer->rendered_calls[0]['data']['magic_link_url'];
		$parts = explode('/', $magic_url);
		$plain_token = end($parts);
		$this->assertSame(64, strlen((string) $plain_token));

		$stored = $this->magic_link_repository->find_by_token_hash(hash('sha256', (string) $plain_token));
		$this->assertNotNull($stored);
		$this->assertSame('maria@example.com', (string) $stored->get_email());
		$this->assertFalse($stored->is_used());
	}

	/**
	 * Test unknown email with allow_auto_register disabled returns silently without creating token or sending email.
	 *
	 * @return void
	 */
	public function test_unknown_email_without_auto_register_does_not_send_email(): void
	{
		$this->use_case->execute('unknown@example.com', 'http://localhost:8080/entrar/link-magico');

		$this->assertCount(0, $this->mailer->sent_messages);
		$this->assertNull($this->magic_link_repository->find_latest_by_email('unknown@example.com'));
	}

	/**
	 * Test unknown email with allow_auto_register enabled generates token and sends email.
	 *
	 * @return void
	 */
	public function test_unknown_email_with_auto_register_enabled_sends_email(): void
	{
		$this->auth_provider_repository->save(AuthProviderSetting::create(
			AuthProvider::MAGIC_LINK,
			true,
			null,
			null,
			null,
			true,
			['ttl_minutes' => 20, 'allow_auto_register' => true]
		));

		$this->use_case->execute('novo.aluno@example.com', 'http://localhost:8080/entrar/link-magico');

		$this->assertCount(1, $this->mailer->sent_messages);
		$this->assertNotNull($this->magic_link_repository->find_latest_by_email('novo.aluno@example.com'));
	}

	/**
	 * Test requesting again within 60 seconds throws ValidationException cooldown error.
	 *
	 * @return void
	 */
	public function test_cooldown_prevents_frequent_requests(): void
	{
		$user = $this->user_repository->save(User::create(
			'Maria Silva',
			new Email('cooldown@example.com'),
			null,
			null,
			true,
			null,
			null,
			null,
			'student',
			['student']
		));
		$this->user_repository->sync_user_roles((int) $user->get_id(), [2]);

		$this->use_case->execute('cooldown@example.com', 'http://localhost:8080/entrar/link-magico');

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Too many magic link requests. Please wait before trying again');

		$this->use_case->execute('cooldown@example.com', 'http://localhost:8080/entrar/link-magico');
	}

	/**
	 * Test previous pending token is invalidated when a new request arrives after cooldown.
	 *
	 * @return void
	 */
	public function test_new_request_after_cooldown_invalidates_previous_token(): void
	{
		$user = $this->user_repository->save(User::create(
			'Carlos',
			new Email('carlos@example.com'),
			null,
			null,
			true,
			null,
			null,
			null,
			'student',
			['student']
		));
		$this->user_repository->sync_user_roles((int) $user->get_id(), [2]);

		$old_token = $this->magic_link_repository->save(MagicLinkToken::create(
			new Email('carlos@example.com'),
			hash('sha256', 'old-plain-token'),
			(new DateTime())->modify('+10 minutes'),
			null,
			null,
			null,
			null,
			(new DateTime())->modify('-120 seconds')
		));

		$this->use_case->execute('carlos@example.com', 'http://localhost:8080/entrar/link-magico');

		$this->assertTrue($old_token->is_used());
		$this->assertCount(1, $this->mailer->sent_messages);
	}

	/**
	 * Test mailer failure throws ValidationException.
	 *
	 * @return void
	 */
	public function test_mailer_failure_throws_validation_exception(): void
	{
		$user = $this->user_repository->save(User::create(
			'Ana',
			new Email('ana@example.com'),
			null,
			null,
			true,
			null,
			null,
			null,
			'student',
			['student']
		));
		$this->user_repository->sync_user_roles((int) $user->get_id(), [2]);
		$this->mailer->should_fail = true;

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Failed to send magic link email');

		$this->use_case->execute('ana@example.com', 'http://localhost:8080/entrar/link-magico');
	}
}
