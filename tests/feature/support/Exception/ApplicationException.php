<?php

namespace tests\feature\support\Exception;

/**
 * Thrown when an error occurs inside CodeIgniter 3 during feature tests.
 */
class ApplicationException extends CI3ShowErrorException
{
	/** @var string|null */
	protected $file_path;

	/** @var int|null */
	protected $line_number;

	/** @var int|null */
	protected $severity;

	/**
	 * Constructor.
	 *
	 * @param string $message
	 * @param int $code
	 * @param int|null $severity
	 * @param string|null $filename
	 * @param int|null $lineno
	 * @param \Throwable|null $previous
	 */
	public function __construct($message, $code = 0, $severity = null, $filename = null, $lineno = null, $previous = null)
	{
		parent::__construct($message, (int) $code, $previous);
		$this->severity = $severity;
		$this->file_path = $filename;
		$this->line_number = $lineno;

		if ($filename) {
			$this->message .= " in {$filename}";
			if ($lineno) {
				$this->message .= " on line {$lineno}";
			}
		}
	}

	/**
	 * Get severity.
	 *
	 * @return int|null
	 */
	public function getSeverity()
	{
		return $this->severity;
	}
}
