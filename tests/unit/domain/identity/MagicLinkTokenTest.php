<?php

namespace tests\unit\domain\identity;

use app\domain\identity\MagicLinkToken;
use app\domain\identity\value_objects\Email;
use DateTime;
use PHPUnit\Framework\TestCase;

/**
 * Test suite for MagicLinkToken entity.
 */
class MagicLinkTokenTest extends TestCase
{
	/**
	 * Test lifecycle methods for active, used, and expired magic link tokens.
	 *
	 * @return void
	 */
	public function test_magic_link_token_lifecycle(): void
	{
		$expires_at = (new DateTime())->modify('+15 minutes');
		$token = MagicLinkToken::create(
			new Email('student@example.com'),
			hash('sha256', 'plain-token'),
			$expires_at,
			null,
			null,
			'127.0.0.1',
			'PHPUnit'
		);

		$this->assertFalse($token->is_used());
		$this->assertFalse($token->is_expired());
		$this->assertSame('127.0.0.1', $token->get_requested_ip());
		$this->assertSame('PHPUnit', $token->get_user_agent());

		$token->mark_used();
		$this->assertTrue($token->is_used());
		$this->assertNotNull($token->get_used_at());

		$expired_token = MagicLinkToken::create(
			new Email('student@example.com'),
			hash('sha256', 'expired'),
			(new DateTime())->modify('-1 minute')
		);
		$this->assertTrue($expired_token->is_expired());
	}
}
