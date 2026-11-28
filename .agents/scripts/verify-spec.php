<?php

/**
 * Deterministic Implementation Spec Verifier.
 *
 * Validates implementation specification markdown files against the required
 * metadata headers, DDD-Lite section structure, unresolved placeholders, and
 * acceptance criteria checklists.
 *
 * Usage:
 *   php .agents/scripts/verify-spec.php <path/to/spec.md>
 *   php .agents/scripts/verify-spec.php --all
 *
 * Exit Codes:
 *   0 - All validated specs conform to the specification standard.
 *   1 - Invalid arguments or one or more specs failed validation.
 */

declare(strict_types=1);

/**
 * Print CLI usage instructions.
 *
 * @return void
 */
function print_usage(): void
{
	echo "Usage:\n";
	echo "  php .agents/scripts/verify-spec.php <path/to/spec.md>\n";
	echo "  php .agents/scripts/verify-spec.php --all\n";
}

/**
 * Return the required section headings for a given spec type.
 *
 * @param string $spec_type Spec mode ('full' or 'lean')
 * @return array<int, string>
 */
function get_required_sections(string $spec_type): array
{
	if ($spec_type === 'lean') {
		return [
			'## 1. Problema e Objetivo',
			'## 2. Análise Técnica e Arquivos Impactados',
			'## 3. Regras de Negócio e Restrições',
			'## 4. Plano de Testes e Verificação',
			'## 5. Critérios de Aceite',
		];
	}

	return [
		'## 1. Resumo e Escopo',
		'## 2. Regras de Negócio e Casos de Borda',
		'## 3. Banco de Dados',
		'## 4. Camada de Domínio',
		'## 5. Camada de Aplicação',
		'## 6. Camada de Infraestrutura',
		'## 7. Camada de Apresentação',
		'## 8. Plano de Testes e Verificação',
		'## 9. Ordem de Implementação e Critérios de Aceite',
	];
}

/**
 * Extract a metadata header value from the spec content.
 *
 * @param string $content Full markdown content
 * @param string $header_name Header key without colon
 * @return ?string
 */
function extract_header_value(string $content, string $header_name): ?string
{
	$pattern = '/^' . preg_quote($header_name, '/') . ':\s*(.+)$/m';
	if (preg_match($pattern, $content, $matches) !== 1) {
		return null;
	}

	return trim($matches[1]);
}

/**
 * Strip fenced code blocks from markdown content before placeholder checks.
 *
 * @param string $content Full markdown content
 * @return string
 */
function strip_fenced_code_blocks(string $content): string
{
	$lines = preg_split('/\r\n|\r|\n/', $content);
	if ($lines === false) {
		return $content;
	}

	$filtered_lines = [];
	$inside_fence = false;

	foreach ($lines as $line_text) {
		if (preg_match('/^\s*```/', $line_text) === 1) {
			$inside_fence = !$inside_fence;
			continue;
		}

		if (!$inside_fence) {
			$filtered_lines[] = $line_text;
		}
	}

	return implode("\n", $filtered_lines);
}

/**
 * Validate a single spec file and return a list of error messages.
 *
 * @param string $file_path Path to the markdown spec file
 * @return array<int, string>
 */
function validate_spec_file(string $file_path): array
{
	$errors = [];

	if (!is_file($file_path)) {
		return ["File not found: {$file_path}"];
	}

	$content = file_get_contents($file_path);
	if ($content === false) {
		return ["Unable to read file: {$file_path}"];
	}

	$ticket_value = extract_header_value($content, 'TICKET');
	if ($ticket_value === null || $ticket_value === '') {
		$errors[] = 'Missing required metadata header: TICKET:';
	}

	$spec_type = extract_header_value($content, 'TIPO');
	$valid_types = ['full', 'lean'];
	if ($spec_type === null || !in_array($spec_type, $valid_types, true)) {
		$errors[] = 'Metadata header TIPO: must be "full" or "lean".';
	}

	$status_value = extract_header_value($content, 'STATUS');
	$valid_statuses = ['RASCUNHO', 'APROVADO', 'IMPLEMENTADO'];
	if ($status_value === null || !in_array($status_value, $valid_statuses, true)) {
		$errors[] = 'Metadata header STATUS: must be "RASCUNHO", "APROVADO", or "IMPLEMENTADO".';
	}

	if ($spec_type !== null && in_array($spec_type, $valid_types, true)) {
		$required_sections = get_required_sections($spec_type);
		foreach ($required_sections as $section_heading) {
			$heading_pattern = '/^' . preg_quote($section_heading, '/') . '\s*$/m';
			if (preg_match($heading_pattern, $content) !== 1) {
				$errors[] = "Missing required section heading: {$section_heading}";
			}
		}
	}

	$prose_content = strip_fenced_code_blocks($content);
	$prose_lines = preg_split('/\r\n|\r|\n/', $prose_content);
	if ($prose_lines !== false) {
		foreach ($prose_lines as $line_index => $line_text) {
			$line_number = $line_index + 1;
			if (preg_match('/\b(TODO|TBD|FIXME)\b/i', $line_text) === 1) {
				$errors[] = "Unresolved placeholder (TODO/TBD/FIXME) outside code block at line {$line_number}.";
			}
			if (str_contains($line_text, '???')) {
				$errors[] = "Unresolved placeholder (???) outside code block at line {$line_number}.";
			}
			if (preg_match('/\[PREENCHER/i', $line_text) === 1) {
				$errors[] = "Unresolved placeholder ([PREENCHER...]) outside code block at line {$line_number}.";
			}
		}
	}

	if (preg_match('/^- \[[ xX]\]\s+.+/m', $content) !== 1) {
		$errors[] = 'Spec must contain at least one acceptance criteria checklist item (- [ ] or - [x]).';
	}

	return $errors;
}

/**
 * Collect all spec markdown files inside docs/specs/ (excluding README.md).
 *
 * @param string $specs_dir Absolute path to docs/specs
 * @return array<int, string>
 */
function collect_spec_files(string $specs_dir): array
{
	if (!is_dir($specs_dir)) {
		return [];
	}

	$entries = scandir($specs_dir);
	if ($entries === false) {
		return [];
	}

	$spec_files = [];
	foreach ($entries as $entry_name) {
		if ($entry_name === '.' || $entry_name === '..' || $entry_name === 'README.md') {
			continue;
		}
		if (!str_ends_with($entry_name, '.md')) {
			continue;
		}
		$full_path = $specs_dir . '/' . $entry_name;
		if (is_file($full_path)) {
			$spec_files[] = $full_path;
		}
	}

	sort($spec_files);
	return $spec_files;
}

$project_root = dirname(__DIR__, 2);
$arguments = array_slice($argv, 1);

if (count($arguments) !== 1) {
	print_usage();
	exit(1);
}

$target_argument = $arguments[0];
$target_files = [];

if ($target_argument === '--all') {
	$specs_dir = $project_root . '/docs/specs';
	$target_files = collect_spec_files($specs_dir);
	if (empty($target_files)) {
		echo "No spec files found in docs/specs/. Nothing to validate.\n";
		exit(0);
	}
} else {
	$resolved_path = str_starts_with($target_argument, '/')
		? $target_argument
		: $project_root . '/' . $target_argument;
	$target_files[] = $resolved_path;
}

echo "====================================================\n";
echo " Deterministic Implementation Spec Verifier\n";
echo "====================================================\n\n";

$failed_count = 0;

foreach ($target_files as $spec_file) {
	$display_name = str_starts_with($spec_file, $project_root . '/')
		? substr($spec_file, strlen($project_root) + 1)
		: $spec_file;

	$validation_errors = validate_spec_file($spec_file);

	if (empty($validation_errors)) {
		echo " [OK]   {$display_name}\n";
	} else {
		$failed_count++;
		echo " [FAIL] {$display_name}\n";
		foreach ($validation_errors as $error_message) {
			echo "        - {$error_message}\n";
		}
	}
}

echo "\n----------------------------------------------------\n";
echo sprintf(
	"Summary: %d / %d spec(s) passed validation.\n",
	count($target_files) - $failed_count,
	count($target_files)
);
echo "----------------------------------------------------\n";

exit($failed_count === 0 ? 0 : 1);
