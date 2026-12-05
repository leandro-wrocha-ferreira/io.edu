<?php

namespace app\domain\certificate\ports;

/**
 * Port interface for rendering HTML documents into PDF binaries.
 */
interface PdfGeneratorInterface
{
	/**
	 * Render an HTML document as an A4 landscape PDF binary.
	 *
	 * @param string $html Rendered HTML document string
	 * @return string Raw PDF binary bytes
	 */
	public function generate_landscape_a4(string $html): string;
}
