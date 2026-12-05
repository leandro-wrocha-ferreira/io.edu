<?php

namespace app\domain\identity\value_objects;

use app\domain\exceptions\ValidationException;

/**
 * Immutable Value Object representing a transactional email message.
 */
final class EmailMessage
{
	private Email $to_email;
	private string $to_name;
	private string $subject;
	private string $html_body;
	private string $text_body;

	/**
	 * Constructor.
	 *
	 * @param Email $to_email Recipient email address
	 * @param string $to_name Recipient display name
	 * @param string $subject Email subject
	 * @param string $html_body HTML body content
	 * @param string $text_body Plain text body content
	 * @throws ValidationException When subject or body is empty
	 */
	public function __construct(
		Email $to_email,
		string $to_name,
		string $subject,
		string $html_body,
		string $text_body = ''
	)
	{
		$trimmed_subject = trim($subject);
		if ($trimmed_subject === '') {
			throw new ValidationException('Email subject cannot be empty');
		}

		$trimmed_html = trim($html_body);
		$trimmed_text = trim($text_body);
		if ($trimmed_html === '' && $trimmed_text === '') {
			throw new ValidationException('Email body cannot be empty');
		}

		$this->to_email = $to_email;
		$this->to_name = trim($to_name);
		$this->subject = $trimmed_subject;
		$this->html_body = $html_body;
		$this->text_body = $text_body;
	}

	/**
	 * Get recipient email address.
	 *
	 * @return Email
	 */
	public function get_to_email(): Email
	{
		return $this->to_email;
	}

	/**
	 * Get recipient name.
	 *
	 * @return string
	 */
	public function get_to_name(): string
	{
		return $this->to_name;
	}

	/**
	 * Get email subject.
	 *
	 * @return string
	 */
	public function get_subject(): string
	{
		return $this->subject;
	}

	/**
	 * Get HTML body content.
	 *
	 * @return string
	 */
	public function get_html_body(): string
	{
		return $this->html_body;
	}

	/**
	 * Get plain text body content.
	 *
	 * @return string
	 */
	public function get_text_body(): string
	{
		return $this->text_body;
	}

	/**
	 * Return string representation of the email message.
	 *
	 * @return string
	 */
	public function __toString(): string
	{
		if ($this->to_name !== '') {
			return sprintf('%s <%s>: %s', $this->to_name, (string) $this->to_email, $this->subject);
		}

		return sprintf('%s: %s', (string) $this->to_email, $this->subject);
	}
}
