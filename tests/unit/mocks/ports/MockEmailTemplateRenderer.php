<?php

namespace tests\unit\mocks\ports;

use app\domain\identity\ports\EmailTemplateRendererInterface;

/**
 * In-memory mock email template renderer for unit tests.
 */
class MockEmailTemplateRenderer implements EmailTemplateRendererInterface
{
	/** @var array<int, array{template: string, data: array<string, mixed>}> */
	public array $rendered_calls = [];

	/**
	 * Record template rendering call and return deterministic HTML containing passed values.
	 *
	 * @param string $template Template name relative to views/emails/
	 * @param array<string, mixed> $data Template variables
	 * @return string
	 */
	public function render(string $template, array $data = []): string
	{
		$this->rendered_calls[] = [
			'template' => $template,
			'data' => $data,
		];

		$parts = ['<html><body>', '<!-- template:' . $template . ' -->'];
		foreach ($data as $key => $value) {
			if (is_scalar($value)) {
				$parts[] = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
			}
		}
		$parts[] = '</body></html>';

		return implode("\n", $parts);
	}
}
