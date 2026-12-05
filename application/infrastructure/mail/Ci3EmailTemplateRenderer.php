<?php

namespace app\infrastructure\mail;

use app\domain\identity\ports\EmailTemplateRendererInterface;

/**
 * Email template renderer backed by CodeIgniter 3 view loader.
 */
class Ci3EmailTemplateRenderer implements EmailTemplateRendererInterface
{
	/**
	 * Render an email template view from application/views/emails/.
	 *
	 * @param string $template Template name relative to views/emails/
	 * @param array<string, mixed> $data Template variables
	 * @return string Rendered HTML content
	 */
	public function render(string $template, array $data = []): string
	{
		$CI =& get_instance();
		$normalized = ltrim($template, '/');

		return (string) $CI->load->view('emails/' . $normalized, $data, true);
	}
}
