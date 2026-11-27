<?php

namespace tests\feature\support;

use PHPUnit\Framework\Assert;

/**
 * Fluent HTTP Response Assertion wrapper for Feature Tests.
 */
class ResponseAssertion
{
	/** @var int HTTP status code */
	protected int $status_code;

	/** @var string Body content */
	protected string $content;

	/** @var array Response headers */
	protected array $headers;

	/** @var array Session data after request */
	protected array $session;

	/**
	 * Constructor.
	 *
	 * @param int $status_code
	 * @param string $content
	 * @param array $headers
	 * @param array $session
	 */
	public function __construct(int $status_code, string $content, array $headers = [], array $session = [])
	{
		$this->status_code = $status_code;
		$this->content = $content;
		$this->headers = $headers;
		$this->session = $session;
	}

	public function getStatusCode(): int
	{
		return $this->status_code;
	}

	public function getContent(): string
	{
		return $this->content;
	}

	public function getHeaders(): array
	{
		return $this->headers;
	}

	public function getSession(): array
	{
		return $this->session;
	}

	/**
	 * Assert that the response has a given status code.
	 *
	 * @param int $expected_status
	 * @return self
	 */
	public function assertStatus(int $expected_status): self
	{
		Assert::assertSame(
			$expected_status,
			$this->status_code,
			"Expected HTTP status {$expected_status} but received {$this->status_code}. Response: \n" . $this->content
		);

		return $this;
	}

	/**
	 * Assert that response status is 200 OK.
	 *
	 * @return self
	 */
	public function assertOk(): self
	{
		return $this->assertStatus(200);
	}

	/**
	 * Assert that response is a redirect (301, 302, 303, 307, 308).
	 *
	 * @param string|null $uri Expected redirect URI or partial URI
	 * @return self
	 */
	public function assertRedirect(?string $uri = null): self
	{
		Assert::assertTrue(
			in_array($this->status_code, [301, 302, 303, 307, 308], true),
			"Expected a redirect status code (301, 302, 303, 307, 308) but received {$this->status_code}."
		);

		if ($uri !== null) {
			$location = $this->headers['Location'] ?? '';
			Assert::assertNotEmpty($location, 'Redirect response does not have a Location header.');
			Assert::assertStringContainsString($uri, $location, "Expected redirect location to contain '{$uri}', found '{$location}'.");
		}

		return $this;
	}

	/**
	 * Assert that the response contains the given string.
	 *
	 * @param string $needle
	 * @return self
	 */
	public function assertSee(string $needle): self
	{
		Assert::assertStringContainsString($needle, $this->content, "Failed asserting that response contains '{$needle}'.");
		return $this;
	}

	/**
	 * Assert that the response does not contain the given string.
	 *
	 * @param string $needle
	 * @return self
	 */
	public function assertDontSee(string $needle): self
	{
		Assert::assertStringNotContainsString($needle, $this->content, "Failed asserting that response does not contain '{$needle}'.");
		return $this;
	}

	/**
	 * Decode response content as JSON array.
	 *
	 * @return array
	 */
	public function decodeJson(): array
	{
		$decoded = json_decode($this->content, true);
		Assert::assertIsArray($decoded, "Failed asserting that response content is valid JSON: \n" . $this->content);
		return $decoded;
	}

	/**
	 * Decode response content as JSON array (alias for decodeJson).
	 *
	 * @return array
	 */
	public function json(): array
	{
		return $this->decodeJson();
	}

	/**
	 * Assert that the response is valid JSON and optionally contains subset.
	 *
	 * @param array|null $subset
	 * @return self
	 */
	public function assertJson(?array $subset = null): self
	{
		$decoded = $this->decodeJson();

		if ($subset !== null) {
			foreach ($subset as $key => $value) {
				Assert::assertArrayHasKey($key, $decoded, "Failed asserting that JSON contains key '{$key}'.");
				Assert::assertEquals($value, $decoded[$key], "Failed asserting that JSON key '{$key}' matches expected value.");
			}
		}

		return $this;
	}

	/**
	 * Assert that a session key exists (and optionally equals expected value).
	 *
	 * @param string $key
	 * @param mixed $value
	 * @return self
	 */
	public function assertSessionHas(string $key, $value = null): self
	{
		Assert::assertArrayHasKey($key, $this->session, "Session does not contain key '{$key}'.");

		if ($value !== null) {
			Assert::assertEquals($value, $this->session[$key], "Session key '{$key}' does not match expected value.");
		}

		return $this;
	}

	/**
	 * Assert that a session key does not exist.
	 *
	 * @param string $key
	 * @return self
	 */
	public function assertSessionMissing(string $key): self
	{
		Assert::assertArrayNotHasKey($key, $this->session, "Session unexpectedly contains key '{$key}'.");
		return $this;
	}
}
