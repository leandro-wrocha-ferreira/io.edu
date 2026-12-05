<?php

namespace app\domain\identity\ports;

/**
 * Output port for rendering transactional email HTML templates.
 */
interface EmailTemplateRendererInterface
{
	/**
	 * Render an email template view into an HTML string.
	 *
	 * @param string $template Template name relative to views/emails/ (e.g. 'confirm_email')
	 * @param array<string, mixed> $data Template variables
	 * @return string Rendered HTML content
	 */
	public function render(string $template, array $data = []): string;
}
